<script setup>
defineProps({
    modelValue: { type: [String, Number, Array], default: '' },
    options: { type: Array, default: () => [] },
    placeholder: { type: String, default: '' },
    multiple: { type: Boolean, default: false },
    disabled: { type: Boolean, default: false },
    invalid: { type: Boolean, default: false },
});
const emit = defineEmits(['update:modelValue']);

function onChange(event) {
    if (event.target.multiple) {
        emit('update:modelValue', Array.from(event.target.selectedOptions).map((option) => option.value));

        return;
    }

    emit('update:modelValue', event.target.value);
}
</script>

<template>
    <select
        :value="modelValue"
        :multiple="multiple"
        :disabled="disabled"
        :aria-invalid="invalid ? 'true' : null"
        class="t-select"
        :class="{ 't-select--error': invalid }"
        @change="onChange"
    >
        <option v-if="placeholder && !multiple" value="">{{ placeholder }}</option>
        <option
            v-for="option in options"
            :key="option.value"
            :value="option.value"
            :selected="multiple ? (modelValue || []).includes(option.value) : null"
        >
            {{ option.label }}
        </option>
    </select>
</template>
