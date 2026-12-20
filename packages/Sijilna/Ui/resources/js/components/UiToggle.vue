<script setup>
const props = defineProps({
    modelValue: { type: Boolean, default: false },
    id: { type: String, default: '' },
    name: { type: String, default: '' },
    value: { type: [String, Number, Boolean], default: '1' },
    disabled: { type: Boolean, default: false },
    label: { type: String, default: '' },
});

const emit = defineEmits(['update:modelValue', 'change']);

function onChange(event) {
    emit('update:modelValue', event.target.checked);
    emit('change', event);
}
</script>

<template>
    <label class="t-toggle" :class="{ 't-toggle--disabled': disabled }">
        <input
            :id="id || undefined"
            type="checkbox"
            role="switch"
            class="t-toggle__input"
            :name="name || undefined"
            :value="value"
            :checked="modelValue"
            :disabled="disabled"
            :aria-label="label || undefined"
            @change="onChange"
        />
        <span class="t-toggle__track" aria-hidden="true">
            <span class="t-toggle__thumb"></span>
        </span>
        <span v-if="$slots.default" class="t-toggle__label"><slot /></span>
    </label>
</template>
