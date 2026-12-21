<script setup>
import UiField from './UiField.vue';

defineProps({
    id: { type: String, default: '' },
    name: { type: String, required: true },
    label: { type: String, default: '' },
    modelValue: { type: [String, Number], default: '' },
    type: { type: String, default: 'text' },
    placeholder: { type: String, default: '' },
    required: { type: Boolean, default: false },
    error: { type: String, default: '' },
    hint: { type: String, default: '' },
    hideLabel: { type: Boolean, default: false },
    autocomplete: { type: String, default: '' },
    maxlength: { type: [String, Number], default: null },
    dir: { type: String, default: '' },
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
                :type="type"
                class="t-input"
                :value="modelValue ?? ''"
                :placeholder="placeholder || undefined"
                :autocomplete="autocomplete || undefined"
                :maxlength="maxlength || undefined"
                :dir="dir || undefined"
                :aria-describedby="describedBy"
                :aria-invalid="invalid || undefined"
                :aria-required="required || undefined"
                @input="$emit('update:modelValue', $event.target.value)"
            />
        </template>
    </UiField>
</template>
