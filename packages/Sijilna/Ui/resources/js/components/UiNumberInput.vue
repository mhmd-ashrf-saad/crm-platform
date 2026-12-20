<script setup>
import { computed } from 'vue';

const props = defineProps({
    modelValue: { type: [String, Number, null], default: '' },
    step: { type: [String, Number], default: 'any' },
    min: { type: [String, Number], default: null },
    max: { type: [String, Number], default: null },
    invalid: { type: Boolean, default: false },
    disabled: { type: Boolean, default: false },
    placeholder: { type: String, default: '' },
});
const emit = defineEmits(['update:modelValue']);

const value = computed({
    get: () => props.modelValue ?? '',
    set: (next) => emit('update:modelValue', next === '' ? '' : Number(next)),
});
</script>

<template>
    <input
        v-model="value"
        type="number"
        :step="step"
        :min="min"
        :max="max"
        :placeholder="placeholder"
        :disabled="disabled"
        :aria-invalid="invalid ? 'true' : null"
        class="t-input"
        :class="{ 't-input--error': invalid }"
        inputmode="decimal"
    />
</template>
