<script setup>
import { computed } from 'vue';
import UiField from './UiField.vue';

const props = defineProps({
    id: { type: String, default: '' },
    name: { type: String, default: '' },
    label: { type: String, default: '' },
    modelValue: { type: [String, Number, Array], default: '' },
    options: { type: Array, default: () => [] },
    placeholder: { type: String, default: '' },
    multiple: { type: Boolean, default: false },
    required: { type: Boolean, default: false },
    error: { type: String, default: '' },
    hint: { type: String, default: '' },
    hideLabel: { type: Boolean, default: false },
    disabled: { type: Boolean, default: false },
    invalid: { type: Boolean, default: false },
    testid: { type: String, default: '' },
});

const emit = defineEmits(['update:modelValue', 'change']);

const hasField = computed(() => Boolean(props.name || props.label || props.error || props.hint));
const isInvalid = computed(() => Boolean(props.error) || props.invalid);

function selected(option) {
    if (props.multiple) {
        return (props.modelValue || []).map(String).includes(String(option.value));
    }

    return String(option.value) === String(props.modelValue ?? '');
}

function onChange(event) {
    if (event.target.multiple) {
        emit('update:modelValue', Array.from(event.target.selectedOptions).map((option) => option.value));
    } else {
        emit('update:modelValue', event.target.value);
    }

    emit('change', event);
}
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
            <select
                :id="fieldId || undefined"
                :name="name || undefined"
                :data-testid="testid || undefined"
                class="t-select"
                :class="{ 't-select--error': isInvalid }"
                :multiple="multiple"
                :disabled="disabled"
                :aria-describedby="describedBy"
                :aria-invalid="isInvalid || undefined"
                :aria-required="required || undefined"
                @change="onChange"
            >
                <option v-if="placeholder && !multiple" value="">{{ placeholder }}</option>
                <option
                    v-for="option in options"
                    :key="option.value"
                    :value="option.value"
                    :selected="selected(option)"
                >
                    {{ option.label }}
                </option>
            </select>
        </template>
    </UiField>

    <select
        v-else
        :id="id || undefined"
        :name="name || undefined"
        :data-testid="testid || undefined"
        class="t-select"
        :class="{ 't-select--error': isInvalid }"
        :multiple="multiple"
        :disabled="disabled"
        :aria-invalid="isInvalid || undefined"
        @change="onChange"
    >
        <option v-if="placeholder && !multiple" value="">{{ placeholder }}</option>
        <option
            v-for="option in options"
            :key="option.value"
            :value="option.value"
            :selected="selected(option)"
        >
            {{ option.label }}
        </option>
    </select>
</template>
