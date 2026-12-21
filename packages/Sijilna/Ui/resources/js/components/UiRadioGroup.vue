<script setup>
defineProps({
    modelValue: { type: [String, Number], default: '' },
    name: { type: String, required: true },
    options: { type: Array, default: () => [] },
    disabled: { type: Boolean, default: false },
});
const emit = defineEmits(['update:modelValue']);
</script>

<template>
    <div class="t-check-group" role="radiogroup">
        <label v-for="option in options" :key="option.value" class="t-check-option">
            <input
                type="radio"
                class="t-radio"
                :name="name"
                :value="option.value"
                :checked="modelValue === option.value"
                :disabled="disabled"
                @change="$emit('update:modelValue', option.value)"
            />
            <span>{{ option.label }}</span>
        </label>
    </div>
</template>
