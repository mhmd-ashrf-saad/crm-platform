<script setup>
import UiIcon from './UiIcon.vue';

defineProps({
    uid: { type: String, required: true },
    labels: { type: Object, default: () => ({}) },
    search: { type: String, default: '' },
    filterCount: { type: Number, default: 0 },
    disabled: { type: Boolean, default: false },
});

const emit = defineEmits(['update:search', 'search-submit', 'open-filter']);
</script>

<template>
    <div class="t-datagrid__toolbar toolbar" data-testid="datagrid.toolbar">
        <div class="t-datagrid__toolbar-left toolbarLeft" data-testid="datagrid.toolbar.left">
            <span class="t-datagrid__slot" :data-datagrid-slot-target="`leftBefore-${uid}`"></span>

            <label class="t-datagrid__search" data-testid="datagrid.toolbar.search-box">
                <UiIcon name="search" :size="14" :stroke-width="2" />
                <input
                    type="text"
                    name="search"
                    data-testid="datagrid.toolbar.search"
                    class="t-datagrid__search-input"
                    :value="search"
                    :aria-label="labels.search"
                    :placeholder="labels.search"
                    autocomplete="off"
                    :disabled="disabled"
                    @input="emit('update:search', $event.target.value)"
                    @keydown.enter.prevent="emit('search-submit')"
                >
            </label>

            <button
                type="button"
                class="t-btn t-btn--secondary t-btn--sm t-datagrid__filter-btn"
                data-testid="datagrid.toolbar.filter"
                :class="{ 't-datagrid__filter-btn--active': filterCount > 0 }"
                :aria-label="labels.filter"
                :disabled="disabled"
                @click="emit('open-filter')"
            >
                <UiIcon name="filter" :size="14" :stroke-width="2" />
                <span class="sr-only">{{ labels.filter }}</span>
                <span v-if="filterCount > 0" class="t-datagrid__filter-count" data-testid="datagrid.toolbar.filter-count">{{ filterCount }}</span>
            </button>

            <slot name="left-controls" />

            <span class="t-datagrid__slot" :data-datagrid-slot-target="`leftAfter-${uid}`"></span>
        </div>

        <div class="t-datagrid__toolbar-right toolbarRight" data-testid="datagrid.toolbar.right">
            <slot name="right" />

            <span class="t-datagrid__slot" :data-datagrid-slot-target="`rightBefore-${uid}`"></span>
            <span class="t-datagrid__slot" :data-datagrid-slot-target="`rightAfter-${uid}`"></span>
        </div>
    </div>
</template>
