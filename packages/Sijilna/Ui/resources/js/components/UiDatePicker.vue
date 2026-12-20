<script setup>
import { computed } from 'vue';

/* Native date / datetime-local input on the kit control geometry. The API
 * value stays the server's format: YYYY-MM-DD for date, YYYY-MM-DD HH:mm:ss
 * for datetime (the format the existing attribute editors submit). */
const props = defineProps({
    modelValue: { type: String, default: '' },
    mode: { type: String, default: 'date' },
    invalid: { type: Boolean, default: false },
    disabled: { type: Boolean, default: false },
    placeholder: { type: String, default: '' },
});
const emit = defineEmits(['update:modelValue']);

const inputValue = computed(() => {
    if (!props.modelValue) {
        return '';
    }

    if (props.mode === 'datetime') {
        return String(props.modelValue).replace(' ', 'T').slice(0, 16);
    }

    return String(props.modelValue).slice(0, 10);
});

function onChange(event) {
    const raw = event.target.value;

    if (!raw) {
        emit('update:modelValue', '');

        return;
    }

    if (props.mode === 'datetime') {
        emit('update:modelValue', raw.replace('T', ' ').slice(0, 16) + ':00');

        return;
    }

    emit('update:modelValue', raw);
}
</script>

<template>
    <input
        :type="mode === 'datetime' ? 'datetime-local' : 'date'"
        :value="inputValue"
        :disabled="disabled"
        :placeholder="placeholder"
        :aria-invalid="invalid ? 'true' : null"
        class="t-input"
        :class="{ 't-input--error': invalid }"
        @change="onChange"
    />
</template>
