<script setup>
defineProps({
    modelValue: { type: [String, Number], default: '' },
    type: { type: String, default: 'text' },
    inputmode: { type: String, default: undefined },
    invalid: { type: Boolean, default: false },
    disabled: { type: Boolean, default: false },
    placeholder: { type: String, default: '' },
    autocomplete: { type: String, default: 'off' },
});
const emit = defineEmits(['update:modelValue', 'enter']);

function onInput(event) {
    emit('update:modelValue', event.target.value);
}
</script>

<template>
    <input
        :type="type"
        :value="modelValue"
        :inputmode="inputmode"
        :placeholder="placeholder"
        :disabled="disabled"
        :autocomplete="autocomplete"
        :aria-invalid="invalid ? 'true' : null"
        class="t-input"
        :class="{ 't-input--error': invalid }"
        @input="onInput"
        @keydown.enter="$emit('enter', $event)"
    />
</template>
