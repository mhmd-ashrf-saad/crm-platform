<script setup>
import UiField from './UiField.vue';

defineProps({
    id: { type: String, default: '' },
    name: { type: String, default: '' },
    label: { type: String, default: '' },
    modelValue: { type: [String, Number], default: '' },
    options: { type: Array, default: () => [] },
    placeholder: { type: String, default: '' },
    required: { type: Boolean, default: false },
    error: { type: String, default: '' },
    hint: { type: String, default: '' },
    hideLabel: { type: Boolean, default: false },
    disabled: { type: Boolean, default: false },
});

const emit = defineEmits(['update:modelValue', 'change']);

function onChange(event) {
    emit('update:modelValue', event.target.value);
    emit('change', event);
}
</script>

<template>
    <UiField
        :id="id"
        :name="name"
        :label="label"
        :required="required"
        :error="error"
        :hint="hint"
        :hide-label="hideLabel"
    >
        <template #default="{ fieldId, describedBy, invalid }">
            <select
                :id="fieldId || undefined"
                :name="name || undefined"
                class="t-select"
                :aria-describedby="describedBy"
                :aria-invalid="invalid || undefined"
                :aria-required="required || undefined"
                :disabled="disabled"
                @change="onChange"
            >
                <option v-if="placeholder" value="">{{ placeholder }}</option>
                <option
                    v-for="option in options"
                    :key="option.value"
                    :value="option.value"
                    :selected="String(option.value) === String(modelValue ?? '')"
                >
                    {{ option.label }}
                </option>
            </select>
        </template>
    </UiField>
</template>
