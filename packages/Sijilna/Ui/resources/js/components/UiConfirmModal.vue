<script setup>
import { nextId } from '../lib/unique-id';
import UiModal from './UiModal.vue';

defineProps({
    modelValue: { type: Boolean, default: false },
    title: { type: String, default: '' },
    message: { type: String, default: '' },
    confirmLabel: { type: String, default: '' },
    cancelLabel: { type: String, default: '' },
    danger: { type: Boolean, default: false },
    loading: { type: Boolean, default: false },
});

const emit = defineEmits(['update:modelValue', 'confirm', 'cancel']);

const messageId = nextId('ui-confirm-message');

function cancel() {
    emit('update:modelValue', false);
    emit('cancel');
}

function confirm() {
    emit('confirm');
}
</script>

<template>
    <UiModal
        :model-value="modelValue"
        size="sm"
        :title="title"
        role="alertdialog"
        :described-by="messageId"
        testid="modal.confirm"
        @update:model-value="emit('update:modelValue', $event)"
    >
        <p :id="messageId" class="t-confirm__message">{{ message }}</p>
        <template #footer>
            <button type="button" class="t-btn t-btn--secondary" data-testid="modal.confirm.cancel" @click="cancel">
                {{ cancelLabel }}
            </button>
            <button
                type="button"
                data-testid="modal.confirm.submit"
                class="t-btn"
                :class="danger ? 't-btn--danger' : 't-btn--primary'"
                :disabled="loading"
                @click="confirm"
            >
                {{ confirmLabel }}
            </button>
        </template>
    </UiModal>
</template>
