<script setup>
import { nextTick, reactive, ref } from 'vue';
import UiGlyph from '../components/UiGlyph.vue';
import UiTextInput from '../components/UiTextInput.vue';
import UiTextarea from '../components/UiTextarea.vue';
import UiDatePicker from '../components/UiDatePicker.vue';
import UiFormLayout from '../components/UiFormLayout.vue';

const props = defineProps({
    stages: { type: Array, default: () => [] },
    currentStage: { type: Object, required: true },
    updateUrl: { type: String, required: true },
    leadValue: { type: [String, Number], default: '' },
    labels: { type: Object, default: () => ({}) },
});

const current = ref({ ...props.currentStage });
const isUpdating = ref(false);
const dialog = ref(null);
const dialogForm = reactive({ lead_value: '', lost_reason: '', closed_at: '' });
const saving = ref(false);
const error = ref('');
const panel = ref(null);

const regular = () => props.stages.filter((stage) => !['won', 'lost'].includes(stage.code));
const terminal = () => props.stages.filter((stage) => ['won', 'lost'].includes(stage.code));

function emitFlash(type, message) {
    window.emitter?.emit('add-flash', { type, message });
}

function update(stage, params = null) {
    if (current.value.code === stage.code) {
        return;
    }

    isUpdating.value = true;

    window.axios
        .put(props.updateUrl, params ?? { lead_pipeline_stage_id: stage.id })
        .then((response) => {
            current.value = stage;
            emitFlash('success', response.data.message);

            window.dispatchEvent(new CustomEvent('sijilna:lead-updated'));
            window.dispatchEvent(new CustomEvent('sijilna:timeline-refresh'));
        })
        .catch((err) => emitFlash('error', err.response?.data?.message || err.message))
        .finally(() => {
            isUpdating.value = false;
        });
}

function openDialog(stage) {
    if (current.value.code === stage.code) {
        return;
    }

    dialog.value = stage;
    dialogForm.lead_value = props.leadValue;
    dialogForm.lost_reason = '';
    dialogForm.closed_at = '';
    error.value = '';

    nextTick(() => {
        panel.value?.querySelector('input, textarea, button')?.focus();
    });
}

function closeDialog() {
    if (saving.value) {
        return;
    }

    dialog.value = null;
}

function submitDialog() {
    if (!dialog.value || saving.value) {
        return;
    }

    const stage = dialog.value;
    const params = { lead_pipeline_stage_id: stage.id };

    if (stage.code === 'won') {
        params.lead_value = dialogForm.lead_value;
    } else {
        params.lost_reason = dialogForm.lost_reason;
    }

    params.closed_at = dialogForm.closed_at;

    saving.value = true;
    error.value = '';

    window.axios
        .put(props.updateUrl, params)
        .then((response) => {
            current.value = stage;
            dialog.value = null;
            emitFlash('success', response.data.message);
            window.dispatchEvent(new CustomEvent('sijilna:lead-updated'));
            window.dispatchEvent(new CustomEvent('sijilna:timeline-refresh'));
        })
        .catch((err) => {
            error.value = err.response?.data?.message || err.message;
        })
        .finally(() => {
            saving.value = false;
        });
}

function onDialogKeydown(event) {
    if (event.key === 'Escape') {
        event.preventDefault();
        closeDialog();

        return;
    }

    if (event.key !== 'Tab' || !panel.value) {
        return;
    }

    const items = Array.from(
        panel.value.querySelectorAll('button, [href], input, select, textarea, [tabindex]:not([tabindex="-1"])')
    ).filter((el) => !el.disabled && el.offsetParent !== null);

    if (!items.length) {
        return;
    }

    const first = items[0];
    const last = items[items.length - 1];

    if (event.shiftKey && document.activeElement === first) {
        event.preventDefault();
        last.focus();
    } else if (!event.shiftKey && document.activeElement === last) {
        event.preventDefault();
        first.focus();
    }
}
</script>

<template>
    <div class="t-stages" data-testid="lead.stages" :class="{ 't-stages--busy': isUpdating }" role="group" :aria-label="labels.stages">
        <button
            v-for="stage in regular()"
            :key="stage.id"
            type="button"
            class="t-stages__item"
            :class="{ 't-stages__item--current': current.id === stage.id }"
            :aria-current="current.id === stage.id ? 'step' : null"
            :disabled="current.id === stage.id || isUpdating"
            @click="update(stage)"
        >
            {{ stage.name }}
        </button>

        <template v-for="stage in terminal()" :key="stage.id">
            <button
                type="button"
                class="t-stages__item"
                :class="{
                    't-stages__item--current': current.code === stage.code,
                    't-stages__item--won': stage.code === 'won' && current.code === 'won',
                    't-stages__item--lost': stage.code === 'lost' && current.code === 'lost',
                }"
                :disabled="current.code === stage.code || isUpdating"
                @click="openDialog(stage)"
            >
                {{ stage.name }}
            </button>
        </template>
    </div>

    <Teleport to="body">
        <div
            v-if="dialog"
            class="t-dialog-backdrop"
            role="presentation"
            @click.self="closeDialog"
            @keydown="onDialogKeydown"
        >
            <div ref="panel" class="t-dialog" role="dialog" aria-modal="true" :aria-label="labels.needMoreInfo">
                <div class="t-dialog__header">
                    <h3 class="t-dialog__title">{{ labels.needMoreInfo }}</h3>
                    <button
                        type="button"
                        class="t-icon-btn t-icon-btn--sm"
                        :aria-label="labels.cancel"
                        :title="labels.cancel"
                        @click="closeDialog"
                    >
                        <UiGlyph name="close" :size="16" />
                    </button>
                </div>

                <form class="t-dialog__body" @submit.prevent="submitDialog">
                    <UiFormLayout v-if="dialog.code === 'won'" :label="labels.wonValue" required>
                        <UiTextInput v-model="dialogForm.lead_value" type="text" inputmode="decimal" />
                    </UiFormLayout>

                    <UiFormLayout v-else :label="labels.lostReason">
                        <UiTextarea v-model="dialogForm.lost_reason" :rows="3" />
                    </UiFormLayout>

                    <UiFormLayout :label="labels.closedAt">
                        <UiDatePicker v-model="dialogForm.closed_at" mode="datetime" />
                    </UiFormLayout>

                    <p v-if="error" class="t-form-field__error" role="alert">{{ error }}</p>

                    <div class="t-dialog__footer" style="margin-inline: calc(var(--t-spacing-4) * -1); margin-block-end: calc(var(--t-spacing-4) * -1)">
                        <button type="button" class="t-btn t-btn--tertiary" @click="closeDialog">{{ labels.cancel }}</button>
                        <button type="submit" class="t-btn t-btn--primary" :disabled="saving">{{ labels.save }}</button>
                    </div>
                </form>
            </div>
        </div>
    </Teleport>
</template>
