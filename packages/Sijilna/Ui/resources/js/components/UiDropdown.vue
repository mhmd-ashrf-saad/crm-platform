<script setup>
import { nextTick, onBeforeUnmount, ref } from 'vue';
import UiIcon from './UiIcon.vue';

const props = defineProps({
    items: { type: Array, default: () => [] },
    label: { type: String, default: '' },
    align: { type: String, default: 'end' },
    toggleClass: { type: String, default: 't-icon-btn t-icon-btn--sm' },
    toggleIcon: { type: String, default: 'more' },
    showToggleIcon: { type: Boolean, default: true },
    testid: { type: String, default: 'dropdown' },
});

const emit = defineEmits(['select']);

const open = ref(false);
const root = ref(null);
const panel = ref(null);
const trigger = ref(null);

function toggle() {
    open.value = ! open.value;

    if (open.value) {
        document.addEventListener('click', onOutside, true);
        nextTick(() => panel.value?.querySelector('button, a')?.focus());
        return;
    }

    document.removeEventListener('click', onOutside, true);
}

function close(returnFocus = false) {
    open.value = false;
    document.removeEventListener('click', onOutside, true);

    if (returnFocus) {
        trigger.value?.focus();
    }
}

function onOutside(event) {
    if (! root.value?.contains(event.target)) {
        close();
    }
}

function onKeydown(event) {
    const nodes = Array.from(panel.value?.querySelectorAll('button:not(:disabled), a[href]') || []);
    const current = nodes.indexOf(document.activeElement);

    if (event.key === 'Escape') {
        event.stopPropagation();
        close(true);
    } else if (event.key === 'ArrowDown') {
        event.preventDefault();
        nodes[(current + 1 + nodes.length) % nodes.length]?.focus();
    } else if (event.key === 'ArrowUp') {
        event.preventDefault();
        nodes[(current - 1 + nodes.length) % nodes.length]?.focus();
    } else if (event.key === 'Tab') {
        close();
    }
}

function choose(item) {
    close();
    emit('select', item);
}

onBeforeUnmount(() => document.removeEventListener('click', onOutside, true));
</script>

<template>
    <div ref="root" class="t-dropdown" :data-testid="testid" @keydown="onKeydown">
        <button
            ref="trigger"
            type="button"
            :class="toggleClass"
            :data-testid="testid + '.trigger'"
            :aria-label="label || undefined"
            :title="label || undefined"
            aria-haspopup="menu"
            :aria-expanded="open ? 'true' : 'false'"
            @click.stop="toggle"
        >
            <slot name="toggle">
                <UiIcon v-if="showToggleIcon" :name="toggleIcon" :size="16" :stroke-width="2" />
            </slot>
        </button>

        <div
            v-if="open"
            ref="panel"
            class="t-dropdown__panel"
            :class="align === 'start' ? 't-dropdown__panel--bottom-start' : 't-dropdown__panel--bottom-end'"
            :data-testid="testid + '.menu'"
            role="menu"
        >
            <slot name="menu">
                <template v-for="(item, index) in items" :key="item.key || index">
                    <div v-if="item.divider" class="t-dropdown__divider" role="separator"></div>
                    <button
                        v-else
                        type="button"
                        role="menuitem"
                        :data-testid="testid + '.item'"
                        class="t-dropdown__item"
                        :class="{ 't-dropdown__item--danger': item.danger }"
                        :disabled="item.disabled"
                        @click="choose(item)"
                    >
                        <slot name="item" :item="item">
                            <UiIcon v-if="item.icon" :name="item.icon" :size="16" :stroke-width="1.8" />
                            <span>{{ item.label }}</span>
                        </slot>
                    </button>
                </template>
            </slot>
        </div>
    </div>
</template>
