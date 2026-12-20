<script setup>
import UiIcon from './UiIcon.vue';

const props = defineProps({
    modelValue: { type: [String, Number, null], default: '' },
    options: { type: Array, default: () => [] },
    id: { type: String, default: '' },
    name: { type: String, default: '' },
    placeholder: { type: String, default: '' },
    disabled: { type: Boolean, default: false },
    label: { type: String, default: '' },
});

const emit = defineEmits(['update:modelValue', 'change']);

function onChange(event) {
    emit('update:modelValue', event.target.value);
    emit('change', event);
}
</script>

<template>
    <span class="t-select">
        <select
            :id="id || undefined"
            :name="name || undefined"
            class="t-select__control"
            :value="modelValue"
            :disabled="disabled"
            :aria-label="label || undefined"
            @change="onChange"
        >
            <option v-if="placeholder" value="" disabled>{{ placeholder }}</option>
            <option
                v-for="option in options"
                :key="option.value"
                :value="option.value"
            >
                {{ option.label }}
            </option>
        </select>
        <span class="t-select__chevron" aria-hidden="true">
            <UiIcon name="chevron-down" :size="14" />
        </span>
    </span>
</template>
