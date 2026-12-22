<script setup>
import { nextTick, onBeforeUnmount, ref, watch } from 'vue';
import UiIcon from './UiIcon.vue';

const props = defineProps({
    modelValue: { type: Boolean, default: false },
    size: { type: String, default: 'md' },
    title: { type: String, default: '' },
    labels: { type: Object, default: () => ({}) },
    testid: { type: String, default: 'modal' },
});

const emit = defineEmits(['update:modelValue']);

const panel = ref(null);
let lastActive = null;

function close() {
    emit('update:modelValue', false);
}

function focusables() {
    if (! panel.value) {
        return [];
    }

    return Array.from(panel.value.querySelectorAll('input, select, textarea, button, [href], [tabindex]:not([tabindex="-1"])'))
        .filter((el) => ! el.disabled && el.offsetParent !== null);
}

function onKeydown(event) {
    if (event.key === 'Escape') {
        event.stopPropagation();
        close();

        return;
    }

    if (event.key !== 'Tab') {
        return;
    }

    const items = focusables();

    if (! items.length) {
        event.preventDefault();

        return;
    }

    const first = items[0];
    const last = items[items.length - 1];
    const active = document.activeElement;

    if (event.shiftKey && (active === first || ! panel.value.contains(active))) {
        event.preventDefault();
        last.focus();
    } else if (! event.shiftKey && (active === last || ! panel.value.contains(active))) {
        event.preventDefault();
        first.focus();
    }
}

watch(() => props.modelValue, async (open) => {
    if (open) {
        lastActive = document.activeElement;
        document.addEventListener('keydown', onKeydown, true);
        await nextTick();
        const focusable = panel.value?.querySelector('input, select, textarea, button, [href], [tabindex]:not([tabindex="-1"])');
        (focusable || panel.value)?.focus();
    } else {
        document.removeEventListener('keydown', onKeydown, true);
        if (lastActive && typeof lastActive.focus === 'function') {
            lastActive.focus();
        }
    }
});

onBeforeUnmount(() => document.removeEventListener('keydown', onKeydown, true));
</script>

<template>
    <Teleport to="body">
        <div v-if="modelValue" class="t-modal-backdrop" :data-testid="testid + '.backdrop'" @click.self="close">
            <div
                ref="panel"
                :data-testid="testid"
                class="t-modal"
                :class="`t-modal--${size}`"
                role="dialog"
                aria-modal="true"
                :aria-label="title || undefined"
                tabindex="-1"
            >
                <header class="t-modal__header">
                    <h2 class="t-modal__title" :data-testid="testid + '.title'">{{ title }}</h2>
                    <button type="button" class="t-icon-btn t-icon-btn--sm" :data-testid="testid + '.close'" :aria-label="labels.close || 'Close'" @click="close">
                        <UiIcon name="close" :size="16" />
                    </button>
                </header>
                <div class="t-modal__body" :data-testid="testid + '.body'">
                    <slot />
                </div>
                <footer v-if="$slots.footer" class="t-modal__footer" :data-testid="testid + '.footer'">
                    <slot name="footer" />
                </footer>
            </div>
        </div>
    </Teleport>
</template>
