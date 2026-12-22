<script setup>
import { ref } from 'vue';
import UiIcon from './UiIcon.vue';
import UiKbd from './UiKbd.vue';

defineProps({
    modelValue: { type: String, default: '' },
    placeholder: { type: String, default: '' },
    label: { type: String, default: '' },
    shortcutLabel: { type: String, default: '' },
    showShortcut: { type: Boolean, default: false },
    open: { type: Boolean, default: false },
    controls: { type: String, default: '' },
    activeDescendant: { type: String, default: '' },
    size: { type: String, default: 'md' },
    testid: { type: String, default: '' },
});

const emit = defineEmits(['update:modelValue', 'keydown', 'focus', 'click']);

const inputEl = ref(null);

function onInput(event) {
    emit('update:modelValue', event.target.value);
}

function focus() {
    inputEl.value?.focus();
}

function select() {
    inputEl.value?.select();
}

defineExpose({ focus, select, inputEl });
</script>

<template>
    <div
        class="t-search-input"
        :data-testid="testid || undefined"
        :class="[`t-search-input--${size}`, { 't-search-input--open': open, 't-search-input--shortcut': showShortcut && ! modelValue }]"
    >
        <span class="t-search-input__icon" aria-hidden="true">
            <UiIcon name="search" :size="20" :stroke-width="1.6" />
        </span>

        <input
            ref="inputEl"
            :value="modelValue"
            type="text"
            :data-testid="testid ? testid + '.input' : undefined"
            class="t-search-input__field"
            :placeholder="placeholder"
            :aria-label="label || placeholder"
            :aria-controls="controls || undefined"
            :aria-activedescendant="activeDescendant || undefined"
            aria-autocomplete="list"
            autocomplete="off"
            autocapitalize="off"
            spellcheck="false"
            @input="onInput"
            @keydown="$emit('keydown', $event)"
            @focus="$emit('focus', $event)"
            @click="$emit('click', $event)"
        />

        <span v-if="showShortcut && ! modelValue" class="t-search-input__kbd">
            <UiKbd :label="shortcutLabel" />
        </span>

        <slot name="trailing" />
    </div>
</template>
