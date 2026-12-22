<script setup>
import UiIcon from './UiIcon.vue';

const props = defineProps({
    modelValue: { type: Boolean, default: false },
    indeterminate: { type: Boolean, default: false },
    label: { type: String, default: '' },
    disabled: { type: Boolean, default: false },
    testid: { type: String, default: '' },
});

const emit = defineEmits(['update:modelValue']);

function toggle() {
    if (props.disabled) {
        return;
    }

    emit('update:modelValue', ! props.modelValue);
}
</script>

<template>
    <button
        type="button"
        :data-testid="testid || undefined"
        class="t-checkbox"
        :class="{ 't-checkbox--checked': modelValue || indeterminate }"
        role="checkbox"
        :aria-checked="indeterminate ? 'mixed' : (modelValue ? 'true' : 'false')"
        :aria-label="label || undefined"
        :disabled="disabled"
        @click.stop="toggle"
    >
        <UiIcon v-if="indeterminate" name="minus" :size="12" :stroke-width="2.4" />
        <UiIcon v-else-if="modelValue" name="check" :size="12" :stroke-width="2.4" />
    </button>
</template>
