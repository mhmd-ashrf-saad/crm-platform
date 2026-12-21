<script setup>
defineProps({
    id: { type: String, default: '' },
    name: { type: String, required: true },
    label: { type: String, default: '' },
    modelValue: { type: Boolean, default: false },
    valueOn: { type: String, default: '1' },
    valueOff: { type: String, default: '0' },
    disabled: { type: Boolean, default: false },
});

defineEmits(['update:modelValue']);
</script>

<template>
    <div class="t-field t-switch-field" :data-field="name">
        <input
            type="hidden"
            :name="name"
            :value="modelValue ? valueOn : valueOff"
        />

        <div class="t-switch-field__row">
            <button
                :id="id || name"
                type="button"
                role="switch"
                class="t-switch"
                :class="{ 't-switch--on': modelValue }"
                :aria-checked="modelValue ? 'true' : 'false'"
                :disabled="disabled"
                @click="$emit('update:modelValue', ! modelValue)"
            >
                <span class="t-switch__thumb" aria-hidden="true"></span>
            </button>

            <label v-if="label" :for="id || name" class="t-field__label">
                <span>{{ label }}</span>
            </label>
        </div>
    </div>
</template>
