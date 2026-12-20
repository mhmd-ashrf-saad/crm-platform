<script setup>
defineProps({
    modelValue: { type: String, default: '' },
    rows: { type: [String, Number], default: 3 },
    invalid: { type: Boolean, default: false },
    disabled: { type: Boolean, default: false },
    placeholder: { type: String, default: '' },
});
const emit = defineEmits(['update:modelValue']);
</script>

<template>
    <textarea
        :value="modelValue"
        :rows="rows"
        :placeholder="placeholder"
        :disabled="disabled"
        :aria-invalid="invalid ? 'true' : null"
        class="t-textarea"
        :class="{ 't-textarea--error': invalid }"
        @input="$emit('update:modelValue', $event.target.value)"
    ></textarea>
</template>
