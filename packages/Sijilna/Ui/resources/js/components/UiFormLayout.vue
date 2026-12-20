<script setup>
defineProps({
    label: { type: String, default: '' },
    forId: { type: String, default: '' },
    required: { type: Boolean, default: false },
    hint: { type: String, default: '' },
    error: { type: String, default: '' },
});
</script>

<template>
    <div class="t-form-field">
        <label v-if="label" class="t-form-field__label" :for="forId || undefined">
            {{ label }}
            <span v-if="required" class="t-form-field__required" aria-hidden="true">*</span>
        </label>
        <div class="t-form-field__control">
            <slot />
        </div>
        <p v-if="hint && !error" class="t-form-field__hint">{{ hint }}</p>
        <p v-if="error" class="t-form-field__error" role="alert">{{ error }}</p>
    </div>
</template>
