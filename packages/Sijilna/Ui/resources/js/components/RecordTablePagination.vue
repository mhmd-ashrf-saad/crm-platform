<script setup>
import { computed, nextTick, ref } from 'vue';
import UiIcon from './UiIcon.vue';

const props = defineProps({
    meta: { type: Object, default: () => ({}) },
    labels: { type: Object, default: () => ({}) },
});

const emit = defineEmits(['page', 'per-page']);

const open = ref(false);
const trigger = ref(null);
const menu = ref(null);
const menuId = 'datagrid-pagination-menu';

const options = computed(() => props.meta.per_page_options || [10, 20, 30, 40, 50]);

const currentPage = computed(() => Number(props.meta.current_page || 1));
const lastPage = computed(() => Number(props.meta.last_page || 1));
const perPage = computed(() => Number(props.meta.per_page || 10));

function go(delta) {
    const next = currentPage.value + delta;

    if (next >= 1 && next <= lastPage.value) {
        emit('page', next);
    }
}

function toggle() {
    open.value = ! open.value;

    if (open.value) {
        nextTick(() => menu.value?.querySelector('[role="menuitem"]')?.focus());
    }
}

function close(returnFocus = false) {
    open.value = false;

    if (returnFocus) {
        trigger.value?.focus();
    }
}

function onKeydown(event) {
    if (event.key === 'Escape' && open.value) {
        event.preventDefault();
        close(true);

        return;
    }

    if (! open.value || (event.key !== 'ArrowDown' && event.key !== 'ArrowUp')) {
        return;
    }

    const items = Array.from(menu.value?.querySelectorAll('[role="menuitem"]') || []);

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

function choose(option) {
    close(true);
    emit('per-page', Number(option));
}
</script>

<template>
    <div class="t-datagrid__pagination" data-testid="datagrid.pagination" @keydown="onKeydown">
        <div class="t-pagination__per-page">
            <button
                ref="trigger"
                type="button"
                class="t-btn t-btn--secondary t-btn--sm"
                data-testid="datagrid.pagination.per-page"
                :aria-label="labels.perPage"
                aria-haspopup="menu"
                :aria-expanded="open ? 'true' : 'false'"
                :aria-controls="menuId"
                @click="toggle"
            >
                <span>{{ perPage }}</span>
                <UiIcon name="chevron-down" :size="12" :stroke-width="2" />
            </button>
            <ul v-if="open" ref="menu" :id="menuId" class="t-pagination__menu" data-testid="datagrid.pagination.per-page-menu" role="menu">
                <li v-for="option in options" :key="option">
                    <button
                        type="button"
                        class="t-dropdown__item"
                        data-testid="datagrid.pagination.per-page-option"
                        :data-value="option"
                        :class="{ 't-pagination__menu-item--active': Number(option) === perPage }"
                        role="menuitem"
                        @click="choose(option)"
                    >
                        {{ option }}
                    </button>
                </li>
            </ul>
        </div>

        <span class="t-pagination__range" data-testid="datagrid.pagination.range">
            {{ meta.from ?? 0 }} - {{ meta.to ?? 0 }}
            {{ labels.of }}
            <span data-pagination-total data-testid="datagrid.pagination.total">{{ meta.total ?? 0 }}</span>
        </span>

        <div class="t-pagination__nav" data-testid="datagrid.pagination.nav">
            <button
                type="button"
                class="t-icon-btn t-icon-btn--sm"
                data-testid="datagrid.pagination.prev"
                :aria-label="labels.previousPage"
                :title="labels.previousPage"
                :disabled="currentPage <= 1"
                @click="go(-1)"
            >
                <UiIcon name="chevron-left" :size="16" directional />
            </button>
            <button
                type="button"
                class="t-icon-btn t-icon-btn--sm"
                data-testid="datagrid.pagination.next"
                :aria-label="labels.nextPage"
                :title="labels.nextPage"
                :disabled="currentPage >= lastPage"
                @click="go(1)"
            >
                <UiIcon name="chevron-right" :size="16" directional />
            </button>
        </div>
    </div>
</template>
