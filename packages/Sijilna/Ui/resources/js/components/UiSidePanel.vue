<script setup>
import { nextTick, onBeforeUnmount, ref, watch } from 'vue';
import UiGlyph from './UiGlyph.vue';

/* Twenty side-panel container (constraints 320-600, default 400; the
 * --t-side-panel-width token 500px is the content column's max width).
 * Motion uses the 300ms tier. Focus is trapped while open and returned to
 * the trigger on close; Escape closes the top layer. */
const props = defineProps({
    open: { type: Boolean, default: false },
    title: { type: String, default: '' },
    labels: { type: Object, default: () => ({}) },
    width: { type: Number, default: null },
});
const emit = defineEmits(['update:open', 'close']);

const panel = ref(null);
const widthPx = ref(props.width || 400);
let trigger = null;

watch(
    () => props.open,
    (isOpen) => {
        if (isOpen) {
            trigger = document.activeElement;
            nextTick(() => {
                const first = panel.value?.querySelector('button, [href], input, select, textarea, [tabindex]:not([tabindex="-1"])');
                (first || panel.value)?.focus();
            });
        } else if (trigger && typeof trigger.focus === 'function') {
            trigger.focus();
        }
    }
);

function close() {
    emit('update:open', false);
    emit('close');
}

function focusable() {
    if (!panel.value) {
        return [];
    }

    return Array.from(
        panel.value.querySelectorAll('button, [href], input, select, textarea, [tabindex]:not([tabindex="-1"])')
    ).filter((el) => !el.disabled && el.offsetParent !== null);
}

function onKeydown(event) {
    if (event.key === 'Escape') {
        event.preventDefault();
        close();

        return;
    }

    if (event.key !== 'Tab') {
        return;
    }

    const items = focusable();

    if (!items.length) {
        event.preventDefault();

        return;
    }

    const first = items[0];
    const last = items[items.length - 1];

    if (event.shiftKey && document.activeElement === first) {
        event.preventDefault();
        last.focus();
    } else if (!event.shiftKey && document.activeElement === last) {
        event.preventDefault();
        first.focus();
    }
}

function startResize(event) {
    const startX = event.clientX;
    const startWidth = widthPx.value;
    const direction = document.documentElement.getAttribute('dir') === 'rtl' ? -1 : 1;

    function move(moveEvent) {
        const delta = (moveEvent.clientX - startX) * direction * -1;

        widthPx.value = Math.min(600, Math.max(320, startWidth + delta));
    }

    function stop() {
        window.removeEventListener('pointermove', move);
        window.removeEventListener('pointerup', stop);
    }

    window.addEventListener('pointermove', move);
    window.addEventListener('pointerup', stop, { once: true });
}

onBeforeUnmount(() => {
    if (trigger && typeof trigger.focus === 'function') {
        trigger.focus();
    }
});
</script>

<template>
    <Teleport to="body">
        <div v-if="open" class="t-side-panel-root">
            <div class="t-side-panel-backdrop" @click="close"></div>

            <aside
                ref="panel"
                class="t-side-panel t-side-panel--open"
                role="dialog"
                aria-modal="true"
                :aria-label="title"
                :style="{ '--si-panel-width': widthPx + 'px' }"
                tabindex="-1"
                @keydown="onKeydown"
            >
                <div
                    class="t-side-panel__resize"
                    role="separator"
                    aria-orientation="vertical"
                    :aria-label="labels.resize || title"
                    @pointerdown.prevent="startResize"
                ></div>

                <header class="t-side-panel__header">
                    <h2 class="t-side-panel__title">{{ title }}</h2>
                    <button
                        type="button"
                        class="t-icon-btn t-icon-btn--sm"
                        :aria-label="labels.close || 'Close'"
                        :title="labels.close || 'Close'"
                        @click="close"
                    >
                        <UiGlyph name="close" :size="16" />
                    </button>
                </header>

                <div class="t-side-panel__body">
                    <slot />
                </div>

                <footer v-if="$slots.footer" class="t-side-panel__footer">
                    <slot name="footer" />
                </footer>
            </aside>
        </div>
    </Teleport>
</template>
