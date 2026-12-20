<script setup>
defineProps({
    modelValue: { type: [Boolean, Number, String], default: false },
    id: { type: String, required: true },
    label: { type: String, default: '' },
    disabled: { type: Boolean, default: false },
});
const emit = defineEmits(['update:modelValue']);
</script>

<template>
    <label class="t-toggle" :for="id">
        <input
            :id="id"
            type="checkbox"
            class="t-toggle__input"
            :checked="Boolean(Number(modelValue)) || modelValue === true"
            :disabled="disabled"
            role="switch"
            @change="$emit('update:modelValue', $event.target.checked ? 1 : 0)"
        />
        <span class="t-toggle__track" aria-hidden="true"></span>
        <span v-if="label">{{ label }}</span>
    </label>
</template>
