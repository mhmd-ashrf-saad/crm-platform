<script setup>
import { computed, nextTick, onBeforeUnmount, ref, watch } from 'vue';
import UiGlyph from './UiGlyph.vue';

/* Side panel with two contracts: the inline sticky aside (default, used by
 * the mail link panel) and the teleported drawer when `open` is bound. */
const props = defineProps({
    open: { type: Boolean, default: null },
    variant: { type: String, default: null },
    title: { type: String, default: '' },
    labels: { type: Object, default: () => ({}) },
    width: { type: [Number, String], default: null },
    sticky: { type: Boolean, default: true },
    testid: { type: String, default: 'side-panel' },
});

const emit = defineEmits(['update:open', 'close']);

const mode = computed(() => {
    if (props.variant === 'inline' || props.variant === 'drawer') {
        return props.variant;
    }

    return props.open !== null ? 'drawer' : 'inline';
});

const isDrawer = computed(() => mode.value === 'drawer');

function initialWidth() {
    if (typeof props.width === 'number') {
        return props.width;
    }

    const parsed = parseFloat(props.width);

    return Number.isFinite(parsed) ? parsed : 400;
}

const panel = ref(null);
const widthPx = ref(initialWidth());
let trigger = null;

const panelStyle = computed(() => {
    if (isDrawer.value) {
        return { '--si-panel-width': `${widthPx.value}px` };
    }

    if (props.width === null || props.width === undefined || props.width === '') {
        return {};
    }

    return { '--si-side-panel-width': typeof props.width === 'number' ? `${props.width}px` : props.width };
});

watch(
    () => props.open,
    (isOpen) => {
        if (! isDrawer.value) {
            return;
        }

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
    if (! panel.value) {
        return [];
    }

    return Array.from(
        panel.value.querySelectorAll('button, [href], input, select, textarea, [tabindex]:not([tabindex="-1"])')
    ).filter((el) => ! el.disabled && el.offsetParent !== null);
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

    if (! items.length) {
        event.preventDefault();

        return;
    }

    const first = items[0];
    const last = items[items.length - 1];

    if (event.shiftKey && document.activeElement === first) {
        event.preventDefault();
        last.focus();
    } else if (! event.shiftKey && document.activeElement === last) {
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
    <template v-if="isDrawer">
        <Teleport to="body">
            <div v-if="open" class="t-side-panel-root">
                <div class="t-side-panel-backdrop" @click="close"></div>

                <aside
                    ref="panel"
                    :data-testid="testid"
                    class="t-side-panel t-side-panel--open"
                    role="dialog"
                    aria-modal="true"
                    :aria-label="title"
                    :style="panelStyle"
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
                        <slot name="header">
                            <h2 class="t-side-panel__title">{{ title }}</h2>
                        </slot>

                        <button
                            type="button"
                            class="t-icon-btn t-icon-btn--sm"
                            :data-testid="testid + '.close'"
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

    <aside
        v-else
        :data-testid="testid"
        class="t-side-panel t-side-panel--inline"
        :class="{ 't-side-panel--sticky': sticky }"
        :style="panelStyle"
    >
        <header v-if="title || $slots.header" class="t-side-panel__head">
            <slot name="header">
                <h2 class="t-side-panel__title">{{ title }}</h2>
            </slot>
        </header>

        <div class="t-side-panel__body">
            <slot />
        </div>

        <footer v-if="$slots.footer" class="t-side-panel__foot">
            <slot name="footer" />
        </footer>
    </aside>
</template>
