<script setup>
import { computed } from 'vue';

const props = defineProps({
    id: { type: String, default: '' },
    name: { type: String, default: '' },
    label: { type: String, default: '' },
    required: { type: Boolean, default: false },
    error: { type: String, default: '' },
    hint: { type: String, default: '' },
    hideLabel: { type: Boolean, default: false },
    testid: { type: String, default: '' },
});

const fieldId = computed(() => props.id || props.name || null);
const errorId = computed(() => (props.name ? (props.name + '-error') : null));
const hintId = computed(() => (props.name ? (props.name + '-hint') : null));
const describedBy = computed(() => {
    if (props.error && errorId.value) {
        return errorId.value;
    }

    if (props.hint && hintId.value) {
        return hintId.value;
    }

    return undefined;
});
</script>

<template>
    <div
        class="t-field"
        :class="{ 't-field--error': Boolean(error) }"
        :data-testid="testid || undefined"
        :data-field="name || undefined"
    >
        <label
            v-if="label"
            :for="fieldId || undefined"
            class="t-field__label"
            :class="{ 't-visually-hidden': hideLabel }"
        >
            <span>{{ label }}</span>
            <span v-if="required" class="t-field__required">*</span>
        </label>

        <slot
            :field-id="fieldId"
            :described-by="describedBy"
            :invalid="Boolean(error)"
            :error-id="errorId"
            :hint-id="hintId"
        />

        <p v-if="hint && ! error" :id="hintId || undefined" class="t-field__hint">{{ hint }}</p>

        <p v-if="error" :id="errorId || undefined" class="t-field__error" role="alert">{{ error }}</p>
    </div>
</template>
