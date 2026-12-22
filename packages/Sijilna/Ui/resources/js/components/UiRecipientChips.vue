<script setup>
import { ref } from 'vue';
import UiIcon from './UiIcon.vue';

const props = defineProps({
    modelValue: { type: Array, default: () => [] },
    name: { type: String, default: 'reply_to' },
    inputName: { type: String, default: '' },
    label: { type: String, default: '' },
    placeholder: { type: String, default: '' },
    id: { type: String, default: '' },
    testid: { type: String, default: '' },
});

const emit = defineEmits(['update:modelValue', 'blur']);

const draft = ref('');

function commit() {
    const raw = draft.value.trim();

    draft.value = '';

    if (! raw) {
        return;
    }

    const additions = raw.split(/[\s,;]+/).map((part) => part.trim()).filter(Boolean);
    const next = [...props.modelValue];

    additions.forEach((value) => {
        if (value.includes('@') && ! next.includes(value)) {
            next.push(value);
        }
    });

    if (next.length !== props.modelValue.length) {
        emit('update:modelValue', next);
    }
}

function remove(index) {
    emit('update:modelValue', props.modelValue.filter((_, i) => i !== index));
}

function onKeydown(event) {
    if (['Enter', ',', ';'].includes(event.key)) {
        event.preventDefault();
        commit();
    } else if (event.key === 'Backspace' && ! draft.value && props.modelValue.length) {
        remove(props.modelValue.length - 1);
    }
}
</script>

<template>
    <div class="t-chips" :data-testid="testid || undefined" :class="{ 't-chips--empty': ! modelValue.length }">
        <span
            v-for="(value, index) in modelValue"
            :key="value"
            class="t-chips__chip"
        >
            <bdi dir="ltr">{{ value }}</bdi>
            <button
                type="button"
                class="t-chips__remove"
                :aria-label="`${label || name}: ${value}`"
                @click="remove(index)"
            >
                <UiIcon name="close" :size="10" :stroke-width="2.4" />
            </button>
        </span>

        <input
            :id="id || undefined"
            :data-testid="testid ? testid + '.input' : undefined"
            v-model="draft"
            :name="inputName || `temp-${name}`"
            type="text"
            class="t-chips__input"
            :aria-label="label || undefined"
            :placeholder="placeholder"
            autocomplete="off"
            @keydown="onKeydown"
            @blur="commit(); $emit('blur')"
        >

        <input
            v-for="(value, index) in modelValue"
            :key="`hidden-${value}-${index}`"
            type="hidden"
            :name="`${name}[]`"
            :value="value"
        >
    </div>
</template>
