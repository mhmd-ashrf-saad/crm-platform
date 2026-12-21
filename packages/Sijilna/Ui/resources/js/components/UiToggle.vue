<script setup>
import { computed } from 'vue';

const props = defineProps({
    modelValue: { type: [Boolean, Number, String], default: false },
    id: { type: String, default: '' },
    name: { type: String, default: '' },
    value: { type: [String, Number, Boolean], default: '1' },
    disabled: { type: Boolean, default: false },
    label: { type: String, default: '' },
});

const emit = defineEmits(['update:modelValue', 'change']);

const checked = computed(() => Boolean(Number(props.modelValue)) || props.modelValue === true);

function onChange(event) {
    const next = event.target.checked;
    const numeric = typeof props.modelValue === 'number' || props.modelValue === '0' || props.modelValue === '1';

    emit('update:modelValue', numeric ? (next ? 1 : 0) : next);
    emit('change', event);
}
</script>

<template>
    <label class="t-toggle" :class="{ 't-toggle--disabled': disabled }" :for="id || undefined">
        <input
            :id="id || undefined"
            :name="name || undefined"
            type="checkbox"
            role="switch"
            class="t-toggle__input"
            :value="value"
            :checked="checked"
            :disabled="disabled"
            :aria-label="label || undefined"
            @change="onChange"
        />
        <span class="t-toggle__track" aria-hidden="true">
            <span class="t-toggle__thumb"></span>
        </span>
        <span v-if="label || $slots.default" class="t-toggle__label"><slot>{{ label }}</slot></span>
    </label>
</template>
