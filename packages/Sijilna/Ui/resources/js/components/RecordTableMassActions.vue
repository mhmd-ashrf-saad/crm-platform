<script setup>
import { nextTick, ref } from 'vue';
import UiIcon from './UiIcon.vue';

defineProps({
    actions: { type: Array, default: () => [] },
    count: { type: Number, default: 0 },
    labels: { type: Object, default: () => ({}) },
});

const emit = defineEmits(['clear', 'perform']);

const openMenu = ref(null);
const root = ref(null);

function toggleMenu(index) {
    openMenu.value = openMenu.value === index ? null : index;

    if (openMenu.value !== null) {
        nextTick(() => root.value?.querySelector('[role="menuitem"]')?.focus());
    }
}

function close(returnFocus = false) {
    const index = openMenu.value;

    openMenu.value = null;

    if (returnFocus && index !== null) {
        nextTick(() => root.value?.querySelector(`[data-menu-index="${index}"]`)?.focus());
    }
}

function onKeydown(event) {
    if (event.key === 'Escape' && openMenu.value !== null) {
        event.preventDefault();
        close(true);

        return;
    }

    if (openMenu.value === null || (event.key !== 'ArrowDown' && event.key !== 'ArrowUp')) {
        return;
    }

    const items = Array.from(root.value?.querySelectorAll('[data-testid="datagrid.mass-action.menu"] [role="menuitem"]') || []);

    if (! items.length) {
        return;
    }

    event.preventDefault();

    const current = items.indexOf(document.activeElement);
    const previous = current <= 0 ? items.length - 1 : current - 1;
    const next = event.key === 'ArrowDown'
        ? (current + 1) % items.length
        : previous;

    items[next]?.focus();
}

function perform(action, option = null) {
    close();
    emit('perform', action, option);
}
</script>

<template>
    <div ref="root" class="t-datagrid__mass-actions" data-testid="datagrid.mass-actions" role="status" aria-live="polite" @keydown="onKeydown">
        <span class="t-datagrid__mass-count" data-testid="datagrid.mass-count">{{ labels.selected.replace(':total', String(count)) }}</span>

        <template v-for="(action, index) in actions" :key="action.title">
            <div v-if="action.options && action.options.length" class="t-dropdown">
                <button
                    type="button"
                    class="t-btn t-btn--secondary t-btn--sm"
                    :data-testid="action.icon === 'icon-delete' ? 'datagrid.mass-action.delete' : 'datagrid.mass-action'"
                    :data-action="action.icon || action.title"
                    :data-menu-index="index"
                    aria-haspopup="menu"
                    :aria-expanded="openMenu === index ? 'true' : 'false'"
                    :aria-controls="'datagrid-mass-menu-' + index"
                    @click="toggleMenu(index)"
                >
                    <span>{{ action.title }}</span>
                    <UiIcon name="chevron-down" :size="12" :stroke-width="2" />
                </button>
                <div v-if="openMenu === index" :id="'datagrid-mass-menu-' + index" class="t-dropdown__panel t-datagrid__mass-menu" data-testid="datagrid.mass-action.menu" role="menu">
                    <button
                        v-for="option in action.options"
                        :key="option.value"
                        type="button"
                        class="t-dropdown__item"
                        data-testid="datagrid.mass-action.option"
                        :data-value="option.value"
                        role="menuitem"
                        @click="perform(action, option)"
                    >
                        {{ option.label }}
                    </button>
                </div>
            </div>

            <button
                v-else
                type="button"
                class="t-btn t-btn--sm"
                :data-testid="action.icon === 'icon-delete' ? 'datagrid.mass-action.delete' : 'datagrid.mass-action'"
                :data-action="action.icon || action.title"
                :class="action.icon === 'icon-delete' ? 't-btn--danger' : 't-btn--secondary'"
                @click="perform(action)"
            >
                {{ action.title }}
            </button>
        </template>

        <button
            type="button"
            class="t-icon-btn t-icon-btn--sm"
            data-testid="datagrid.mass-clear"
            :aria-label="labels.clearSelection"
            :title="labels.clearSelection"
            @click="emit('clear')"
        >
            <UiIcon name="close" :size="14" :stroke-width="2" />
        </button>
    </div>
</template>
