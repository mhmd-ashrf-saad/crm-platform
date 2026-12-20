<script setup>
import UiField from './UiField.vue';

defineProps({
    id: { type: String, default: '' },
    name: { type: String, required: true },
    label: { type: String, default: '' },
    modelValue: { type: [String, Number], default: '' },
    options: { type: Array, default: () => [] },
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
            <select
                :id="fieldId || undefined"
                :name="name"
                class="t-select"
                :aria-describedby="describedBy"
                :aria-invalid="invalid || undefined"
                :aria-required="required || undefined"
                @change="$emit('update:modelValue', $event.target.value)"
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
