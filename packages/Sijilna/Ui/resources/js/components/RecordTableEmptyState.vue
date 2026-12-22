<script setup>
import UiEmptyState from './UiEmptyState.vue';

defineProps({
    loading: { type: Boolean, default: false },
    labels: { type: Object, default: () => ({}) },
});
</script>

<template>
    <div v-if="loading" class="t-datagrid__skeleton" data-testid="datagrid.skeleton" aria-busy="true" :aria-label="labels.loading">
        <div v-for="index in 6" :key="index" class="t-datagrid__skeleton-row">
            <span class="t-shimmer t-datagrid__skeleton-box"></span>
            <span class="t-shimmer t-datagrid__skeleton-bar"></span>
            <span class="t-shimmer t-datagrid__skeleton-bar t-datagrid__skeleton-bar--short"></span>
            <span class="t-shimmer t-datagrid__skeleton-bar"></span>
        </div>
    </div>

    <div v-else class="t-datagrid__empty" data-testid="datagrid.empty">
        <UiEmptyState
            testid="datagrid.empty-state"
            icon="search"
            :title="labels.emptyTitle"
            :description="labels.emptyDescription"
        />
    </div>
</template>
