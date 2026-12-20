<script setup>
import UiField from './UiField.vue';

defineProps({
    id: { type: String, default: '' },
    name: { type: String, required: true },
    label: { type: String, default: '' },
    modelValue: { type: [String, Number], default: '' },
    rows: { type: [String, Number], default: 4 },
    placeholder: { type: String, default: '' },
    required: { type: Boolean, default: false },
    error: { type: String, default: '' },
    hint: { type: String, default: '' },
    hideLabel: { type: Boolean, default: false },
});

defineEmits(['update:modelValue']);
</script>

<template>
    <UiField
        :id="id || name"
        :name="name"
        :label="label"
        :required="required"
        :error="error"
        :hint="hint"
        :hide-label="hideLabel"
    >
        <template #default="{ fieldId, describedBy, invalid }">
            <textarea
                :id="fieldId || undefined"
                :name="name"
                class="t-textarea"
                :rows="rows"
                :placeholder="placeholder || undefined"
                :aria-describedby="describedBy"
                :aria-invalid="invalid || undefined"
                :aria-required="required || undefined"
                @input="$emit('update:modelValue', $event.target.value)"
            >{{ modelValue ?? '' }}</textarea>
        </template>
    </UiField>
</template>
