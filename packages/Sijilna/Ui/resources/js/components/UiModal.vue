<script setup>
import { ref } from 'vue';
import { nextId } from '../lib/unique-id';
import { useFocusTrap } from '../lib/useFocusTrap';
import UiIcon from './UiIcon.vue';

const props = defineProps({
    modelValue: { type: Boolean, default: false },
    size: { type: String, default: 'md' },
    title: { type: String, default: '' },
    labels: { type: Object, default: () => ({}) },
    testid: { type: String, default: 'modal' },
    role: { type: String, default: 'dialog' },
    ariaLabel: { type: String, default: '' },
    describedBy: { type: String, default: '' },
});

const emit = defineEmits(['update:modelValue']);

const panel = ref(null);
const titleId = nextId('ui-modal-title');

function close() {
    emit('update:modelValue', false);
}

useFocusTrap({
    container: panel,
    active: () => props.modelValue,
    onEscape: close,
});
</script>

<template>
    <Teleport to="body">
        <div v-if="modelValue" class="t-modal-backdrop" :data-testid="testid + '.backdrop'" @click.self="close">
            <div
                ref="panel"
                :data-testid="testid"
                class="t-modal"
                :class="`t-modal--${size}`"
                :role="role"
                aria-modal="true"
                :aria-labelledby="title ? titleId : undefined"
                :aria-label="title ? undefined : (ariaLabel || 'Dialog')"
                :aria-describedby="describedBy || undefined"
                tabindex="-1"
            >
                <header class="t-modal__header">
                    <h2 :id="titleId" class="t-modal__title" :data-testid="testid + '.title'">{{ title }}</h2>
                    <button type="button" class="t-icon-btn t-icon-btn--sm" :data-testid="testid + '.close'" :aria-label="labels.close || 'Close'" @click="close">
                        <UiIcon name="close" :size="16" />
                    </button>
                </header>
                <div class="t-modal__body" :data-testid="testid + '.body'">
                    <slot />
                </div>
                <footer v-if="$slots.footer" class="t-modal__footer" :data-testid="testid + '.footer'">
                    <slot name="footer" />
                </footer>
            </div>
        </div>
    </Teleport>
</template>
