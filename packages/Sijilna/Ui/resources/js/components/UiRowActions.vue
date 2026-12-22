<script setup>
import { nextTick, onBeforeUnmount, onMounted, ref } from 'vue';
import UiIcon from './UiIcon.vue';

defineProps({
    label: { type: String, default: '' },
    testid: { type: String, default: 'row-actions' },
});

const open = ref(false);
const root = ref(null);
const trigger = ref(null);
const menu = ref(null);

function toggle() {
    open.value = ! open.value;

    if (open.value) {
        nextTick(() => menu.value?.querySelector('[role="menuitem"]')?.focus());
    }
}

function close(focusTrigger = true) {
    open.value = false;

    if (focusTrigger) {
        trigger.value?.focus();
    }
}

function onDocumentClick(event) {
    if (open.value && root.value && ! root.value.contains(event.target)) {
        close(false);
    }
}

function onKeydown(event) {
    if (event.key === 'Escape') {
        event.preventDefault();
        event.stopPropagation();
        close();

        return;
    }

    if (event.key !== 'ArrowDown' && event.key !== 'ArrowUp') {
        return;
    }

    const items = Array.from(menu.value?.querySelectorAll('[role="menuitem"]') || []);

    if (! items.length) {
        return;
    }

    event.preventDefault();

    const current = items.indexOf(document.activeElement);
    const next = event.key === 'ArrowDown'
        ? (current + 1) % items.length
        : (current - 1 + items.length) % items.length;

    items[next]?.focus();
}

onMounted(() => document.addEventListener('mousedown', onDocumentClick, true));
onBeforeUnmount(() => document.removeEventListener('mousedown', onDocumentClick, true));
</script>

<template>
    <div ref="root" class="t-menu" :data-testid="testid" @keydown="onKeydown">
        <button
            ref="trigger"
            type="button"
            class="t-icon-btn t-icon-btn--sm"
            :data-testid="testid + '.trigger'"
            :aria-label="label"
            aria-haspopup="menu"
            :aria-expanded="open ? 'true' : 'false'"
            @click.stop="toggle"
        >
            <UiIcon name="more" :size="20" :stroke-width="2.4" />
        </button>

        <div v-if="open" ref="menu" class="t-menu__panel" :data-testid="testid + '.menu'" role="menu" :aria-label="label">
            <slot :close="close" />
        </div>
    </div>
</template>
