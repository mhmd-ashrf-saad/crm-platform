<script setup>
import { computed } from 'vue';
import UiField from './UiField.vue';

const props = defineProps({
    id: { type: String, default: '' },
    name: { type: String, default: '' },
    label: { type: String, default: '' },
    modelValue: { type: [String, Number], default: '' },
    rows: { type: [String, Number], default: 4 },
    placeholder: { type: String, default: '' },
    required: { type: Boolean, default: false },
    error: { type: String, default: '' },
    hint: { type: String, default: '' },
    hideLabel: { type: Boolean, default: false },
    invalid: { type: Boolean, default: false },
    disabled: { type: Boolean, default: false },
});

defineEmits(['update:modelValue']);

const hasField = computed(() => Boolean(props.name || props.label || props.error || props.hint));
const isInvalid = computed(() => Boolean(props.error) || props.invalid);
</script>

<template>
    <UiField
        v-if="hasField"
        :id="id || name"
        :name="name"
        :label="label"
        :required="required"
        :error="error"
        :hint="hint"
        :hide-label="hideLabel"
    >
        <template #default="{ fieldId, describedBy }">
            <textarea
                :id="fieldId || undefined"
                :name="name || undefined"
                class="t-textarea"
                :class="{ 't-textarea--error': isInvalid }"
                :rows="rows"
                :placeholder="placeholder || undefined"
                :disabled="disabled"
                :aria-describedby="describedBy"
                :aria-invalid="isInvalid || undefined"
                :aria-required="required || undefined"
                @input="$emit('update:modelValue', $event.target.value)"
            >{{ modelValue ?? '' }}</textarea>
        </template>
    </UiField>

    <textarea
        v-else
        :id="id || undefined"
        :name="name || undefined"
        class="t-textarea"
        :class="{ 't-textarea--error': isInvalid }"
        :rows="rows"
        :placeholder="placeholder || undefined"
        :disabled="disabled"
        :aria-invalid="isInvalid || undefined"
        @input="$emit('update:modelValue', $event.target.value)"
    >{{ modelValue ?? '' }}</textarea>
</template>
