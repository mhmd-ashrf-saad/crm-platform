<script setup>
import { computed } from 'vue';
import UiField from './UiField.vue';

const props = defineProps({
    id: { type: String, default: '' },
    name: { type: String, default: '' },
    label: { type: String, default: '' },
    modelValue: { type: [String, Number], default: '' },
    type: { type: String, default: 'text' },
    inputmode: { type: String, default: undefined },
    placeholder: { type: String, default: '' },
    required: { type: Boolean, default: false },
    error: { type: String, default: '' },
    hint: { type: String, default: '' },
    hideLabel: { type: Boolean, default: false },
    autocomplete: { type: String, default: 'off' },
    maxlength: { type: [String, Number], default: null },
    dir: { type: String, default: '' },
    invalid: { type: Boolean, default: false },
    disabled: { type: Boolean, default: false },
    testid: { type: String, default: '' },
});

defineEmits(['update:modelValue', 'enter']);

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
            <input
                :id="fieldId || undefined"
                :name="name || undefined"
                :type="type"
                :data-testid="testid || undefined"
                class="t-input"
                :class="{ 't-input--error': isInvalid }"
                :value="modelValue ?? ''"
                :placeholder="placeholder || undefined"
                :autocomplete="autocomplete || undefined"
                :maxlength="maxlength || undefined"
                :dir="dir || undefined"
                :inputmode="inputmode"
                :disabled="disabled"
                :aria-describedby="describedBy"
                :aria-invalid="isInvalid || undefined"
                :aria-required="required || undefined"
                @input="$emit('update:modelValue', $event.target.value)"
                @keydown.enter="$emit('enter', $event)"
            />
        </template>
    </UiField>

    <input
        v-else
        :id="id || undefined"
        :name="name || undefined"
        :type="type"
        :data-testid="testid || undefined"
        class="t-input"
        :class="{ 't-input--error': isInvalid }"
        :value="modelValue ?? ''"
        :placeholder="placeholder || undefined"
        :autocomplete="autocomplete || undefined"
        :maxlength="maxlength || undefined"
        :dir="dir || undefined"
        :inputmode="inputmode"
        :disabled="disabled"
        :aria-invalid="isInvalid || undefined"
        @input="$emit('update:modelValue', $event.target.value)"
        @keydown.enter="$emit('enter', $event)"
    />
</template>
