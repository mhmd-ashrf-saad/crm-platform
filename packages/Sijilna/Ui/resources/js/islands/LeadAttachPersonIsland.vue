<script setup>
import { nextTick, ref } from 'vue';
import UiGlyph from '../components/UiGlyph.vue';
import UiCombobox from '../components/UiCombobox.vue';

const props = defineProps({
    mode: { type: String, default: 'attach' },
    url: { type: String, required: true },
    searchUrl: { type: String, required: true },
    currentPerson: { type: Object, default: null },
    labels: { type: Object, default: () => ({}) },
});

const open = ref(false);
const person = ref(null);
const errors = ref({});
const saving = ref(false);
const panel = ref(null);

function emitFlash(type, message) {
    window.emitter?.emit('add-flash', { type, message });
}

function save() {
    if (saving.value) {
        return;
    }

    const id = person.value?.id;

    if (!id) {
        errors.value = { person: [props.labels.required] };

        return;
    }

    saving.value = true;
    errors.value = {};

    const form = new FormData();
    form.append('_method', 'PUT');
    form.append('person[id]', String(id));
    form.append('person[name]', person.value?.name ?? '');

    window.axios
        .post(props.url, form)
        .then((response) => {
            emitFlash('success', response.data?.message || props.labels.saved);
            window.location.reload();
        })
        .catch((error) => {
            if (error.response?.status === 422 && error.response.data?.errors) {
                errors.value = error.response.data.errors;
            } else {
                emitFlash('error', error.response?.data?.message || error.message);
            }
        })
        .finally(() => {
            saving.value = false;
        });
}

function openPicker() {
    open.value = true;

    nextTick(() => {
        panel.value?.querySelector('button, input')?.focus();
    });
}

function closePicker() {
    if (saving.value) {
        return;
    }

    open.value = false;
    person.value = null;
    errors.value = {};
}

function onKeydown(event) {
    if (event.key === 'Escape') {
        closePicker();
    }
}
</script>

<template>
    <div v-if="mode === 'change'" class="t-record-person__change">
        <button
            type="button"
            class="t-icon-btn t-icon-btn--sm"
            :aria-label="labels.changeTitle"
            :title="labels.changeTitle"
            aria-haspopup="dialog"
            :aria-expanded="open ? 'true' : 'false'"
            @click="open ? closePicker() : openPicker()"
        >
            <UiGlyph name="edit" :size="16" />
        </button>

        <div v-if="open" ref="panel" class="t-board-popover t-record-person__panel" role="dialog" :aria-label="labels.changeTitle" @keydown="onKeydown">
            <p class="t-form-field__label">{{ labels.person }}</p>
            <UiCombobox
                v-model="person"
                :src="searchUrl"
                search-param="search"
                :placeholder="labels.searchPlaceholder"
                :labels="labels.combobox"
                :can-add-new="false"
                @selected="person = $event"
            />
            <p v-if="errors.person" class="t-form-field__error" role="alert">{{ errors.person[0] }}</p>
            <div class="t-record-show__actions">
                <button type="button" class="t-btn t-btn--primary t-btn--sm" :disabled="saving" @click="save">
                    {{ labels.save }}
                </button>
                <button type="button" class="t-btn t-btn--tertiary t-btn--sm" :disabled="saving" @click="closePicker">
                    {{ labels.cancel }}
                </button>
            </div>
        </div>
    </div>

    <div v-else class="t-record-person__attach">
        <UiCombobox
            v-model="person"
            :src="searchUrl"
            search-param="search"
            :placeholder="labels.searchPlaceholder"
            :labels="labels.combobox"
            :can-add-new="false"
            :invalid="Boolean(errors.person)"
            @selected="person = $event"
        />
        <button type="button" class="t-btn t-btn--primary t-btn--sm" :disabled="saving" @click="save">
            {{ labels.attach }}
        </button>
        <p v-if="errors.person" class="t-form-field__error" role="alert">{{ errors.person[0] }}</p>
    </div>
</template>
