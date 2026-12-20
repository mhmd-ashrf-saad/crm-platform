<script setup>
import UiWidgetCard from './UiWidgetCard.vue';
import UiChart from './UiChart.vue';
import UiCardLegend from './UiCardLegend.vue';
import UiEmptyState from './UiEmptyState.vue';

defineProps({
    title: { type: String, required: true },
    widgetId: { type: String, required: true },
    chartType: { type: String, default: 'bar' },
    labels: { type: Array, default: () => [] },
    datasets: { type: Array, default: () => [] },
    options: { type: Object, default: () => ({}) },
    legend: { type: Array, default: () => [] },
    table: { type: Object, default: null },
    empty: { type: Boolean, default: false },
    emptyTitle: { type: String, default: '' },
    emptyDescription: { type: String, default: '' },
    emptyActionLabel: { type: String, default: '' },
    emptyActionUrl: { type: String, default: '' },
});
</script>

<template>
    <UiWidgetCard
        :title="title"
        :widget-id="widgetId"
    >
        <UiEmptyState
            v-if="empty"
            :title="emptyTitle"
            :description="emptyDescription"
        >
            <template
                v-if="emptyActionLabel && emptyActionUrl"
                #actions
            >
                <a
                    :href="emptyActionUrl"
                    class="t-btn t-btn--secondary t-btn--sm"
                >{{ emptyActionLabel }}</a>
            </template>
        </UiEmptyState>

        <div
            v-else
            class="t-chart-card"
        >
            <div
                v-if="$slots.summary"
                class="t-chart-card__summary"
            >
                <slot name="summary" />
            </div>

            <div class="t-chart-card__canvas">
                <UiChart
                    :type="chartType"
                    :labels="labels"
                    :datasets="datasets"
                    :options="options"
                    :aria-label="title"
                    :table="table"
                />
            </div>

            <UiCardLegend :items="legend" />
        </div>
    </UiWidgetCard>
</template>
