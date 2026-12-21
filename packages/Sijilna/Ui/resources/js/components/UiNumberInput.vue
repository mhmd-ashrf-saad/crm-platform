<script setup>
import UiField from './UiField.vue';

defineProps({
    id: { type: String, default: '' },
    name: { type: String, required: true },
    label: { type: String, default: '' },
    modelValue: { type: [String, Number], default: '' },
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
            <input
                :id="fieldId || undefined"
                :name="name"
                type="text"
                inputmode="decimal"
                dir="ltr"
                class="t-input t-input--number"
                :value="modelValue ?? ''"
                :placeholder="placeholder || undefined"
                :aria-describedby="describedBy"
                :aria-invalid="invalid || undefined"
                :aria-required="required || undefined"
                @input="$emit('update:modelValue', $event.target.value)"
            />
        </template>
    </UiField>
</template>
