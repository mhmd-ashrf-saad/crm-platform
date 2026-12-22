<script setup>
import { computed, onBeforeUnmount, onMounted, reactive } from 'vue';
import UiButton from '../components/UiButton.vue';
import UiChartCard from '../components/UiChartCard.vue';
import UiDashboardCard from '../components/UiDashboardCard.vue';
import UiEmptyState from '../components/UiEmptyState.vue';
import UiWidgetCard from '../components/UiWidgetCard.vue';
import { formatDecimal, formatNumber } from '../lib/format.js';

const props = defineProps({
    widget: { type: String, required: true },
    statsUrl: { type: String, required: true },
    filters: { type: Object, default: () => ({}) },
    labels: { type: Object, default: () => ({}) },
    links: { type: Object, default: () => ({}) },
    trend: { type: Object, default: () => ({ up: '', down: '' }) },
});

const state = reactive({
    loading: true,
    failed: false,
    statistics: null,
});

let sequence = 0;
let controller = null;
let activeFilters = {};

const listWidgets = ['top-persons', 'top-selling-products', 'revenue-by-sources', 'revenue-by-types', 'open-leads-by-states'];

const isListWidget = computed(() => props.widget === 'top-persons' || props.widget === 'top-selling-products');

const rows = computed(() => (Array.isArray(state.statistics) ? state.statistics : []));

const won = computed(() => (state.statistics && state.statistics.total_won_revenue) || null);

const lost = computed(() => (state.statistics && state.statistics.total_lost_revenue) || null);

const isEmpty = computed(() => {
    if (! state.statistics) {
        return false;
    }

    if (props.widget === 'total-leads') {
        return ! (state.statistics.all && state.statistics.all.over_time && state.statistics.all.over_time.length);
    }

    return listWidgets.includes(props.widget) && rows.value.length === 0;
});

const metricCards = computed(() => {
    const metrics = props.labels.metrics || [];
    const source = state.statistics || {};

    return metrics.map((metric) => {
        const stat = source[metric.key] || {};

        let value = '';

        if (metric.format === 'formatted') {
            value = stat.formatted_total ?? '';
        } else if (metric.format === 'decimal') {
            value = formatDecimal(stat.current);
        } else {
            value = formatNumber(stat.current);
        }

        return {
            key: metric.key,
            label: metric.label,
            value,
            progress: stat.progress ?? null,
        };
    });
});

const revenueChart = computed(() => {
    const wonStat = won.value || {};
    const lostStat = lost.value || {};

    return {
        labels: [props.labels.won, props.labels.lost],
        datasets: [{
            colors: ['--sijilna-ui-chart-won', '--sijilna-ui-chart-lost'],
            data: [wonStat.current ?? 0, lostStat.current ?? 0],
        }],
        legend: [
            { label: props.labels.won, color: '--sijilna-ui-chart-won' },
            { label: props.labels.lost, color: '--sijilna-ui-chart-lost' },
        ],
        table: {
            columns: props.labels.tableColumns || [],
            rows: [
                [props.labels.won, formatNumber(wonStat.current ?? 0)],
                [props.labels.lost, formatNumber(lostStat.current ?? 0)],
            ],
        },
    };
});

const totalLeadsChart = computed(() => {
    const source = state.statistics || {};
    const all = (source.all && source.all.over_time) || [];
    const wonSeries = (source.won && source.won.over_time) || [];
    const lostSeries = (source.lost && source.lost.over_time) || [];

    return {
        labels: all.map((point) => point.label),
        datasets: [
            { color: '--sijilna-ui-chart-1', data: all.map((point) => point.count) },
            { color: '--sijilna-ui-chart-2', data: wonSeries.map((point) => point.count) },
            { color: '--sijilna-ui-chart-3', data: lostSeries.map((point) => point.count) },
        ],
        legend: [
            { label: props.labels.series.all, color: '--sijilna-ui-chart-1' },
            { label: props.labels.series.won, color: '--sijilna-ui-chart-2' },
            { label: props.labels.series.lost, color: '--sijilna-ui-chart-3' },
        ],
        table: {
            columns: props.labels.tableColumns || [],
            rows: all.map((point, index) => [
                point.label,
                formatNumber(point.count),
                formatNumber(wonSeries[index] ? wonSeries[index].count : 0),
                formatNumber(lostSeries[index] ? lostSeries[index].count : 0),
            ]),
        },
    };
});

const breakdownChart = computed(() => {
    const items = rows.value;

    return {
        labels: items.map((item) => item.name),
        datasets: [{
            data: items.map((item) => item.total),
        }],
        legend: items.map((item, index) => ({
            label: item.name,
            color: `--sijilna-ui-chart-${(index % 8) + 1}`,
            value: formatNumber(item.total),
        })),
        table: {
            columns: props.labels.tableColumns || [],
            rows: items.map((item) => [item.name, formatNumber(item.total)]),
        },
    };
});

function recordUrl(id) {
    const template = (props.links && props.links.record) || '';

    return template.replace(':id', encodeURIComponent(String(id)));
}

function emailsOf(item) {
    return (item.emails || []).map((email) => email.value).filter(Boolean).join(', ');
}

async function load(filters = activeFilters) {
    const current = ++sequence;

    activeFilters = filters;

    state.loading = true;
    state.failed = false;

    if (controller) {
        controller.abort();
    }

    controller = new AbortController();

    const url = new URL(props.statsUrl, window.location.origin);

    url.searchParams.set('type', props.widget);

    ['start', 'end', 'pipeline_id', 'channel'].forEach((key) => {
        const value = filters[key];

        if (value !== undefined && value !== null && String(value).trim() !== '') {
            url.searchParams.set(key, value);
        }
    });

    try {
        const response = await fetch(url.toString(), {
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
            signal: controller.signal,
        });

        if (! response.ok) {
            throw new Error(`Dashboard stats request failed: ${response.status}`);
        }

        const payload = await response.json();

        if (current !== sequence) {
            return;
        }

        state.statistics = payload.statistics;
    } catch (error) {
        if (error.name === 'AbortError' || current !== sequence) {
            return;
        }

        state.failed = true;
    } finally {
        if (current === sequence) {
            state.loading = false;
        }
    }
}

function onFilters(filters) {
    load(filters || {});
}

onMounted(() => {
    load(props.filters);

    if (window.emitter && typeof window.emitter.on === 'function') {
        window.emitter.on('reporting-filter-updated', onFilters);
    }
});

onBeforeUnmount(() => {
    if (controller) {
        controller.abort();
    }

    if (window.emitter && typeof window.emitter.off === 'function') {
        window.emitter.off('reporting-filter-updated', onFilters);
    }
});
</script>

<template>
    <div
        class="t-widget-root"
        :data-widget="widget"
        :data-dashboard-ready="String(! state.loading)"
    >
        <template v-if="state.loading">
            <UiWidgetCard
                :title="labels.title || ''"
                :widget-id="widget"
                :testid="'dashboard.' + widget + '.loading'"
            >
                <div
                    v-if="widget === 'over-all'"
                    class="t-kpi-grid"
                    aria-hidden="true"
                >
                    <span
                        v-for="n in 6"
                        :key="n"
                        class="t-skeleton t-shimmer t-skeleton--kpi"
                    ></span>
                </div>

                <div
                    v-else-if="isListWidget"
                    class="t-widget-table"
                    aria-hidden="true"
                >
                    <div
                        v-for="n in 5"
                        :key="n"
                        class="t-skeleton-row"
                    >
                        <span class="t-skeleton t-shimmer t-skeleton--row"></span>
                        <span class="t-skeleton t-shimmer t-skeleton--row t-skeleton--short"></span>
                    </div>
                </div>

                <div
                    v-else
                    class="t-chart-card"
                    aria-hidden="true"
                >
                    <div
                        v-if="widget === 'revenue-stats'"
                        class="t-chart-card__summary"
                    >
                        <span class="t-skeleton t-shimmer t-skeleton--kpi"></span>
                        <span class="t-skeleton t-shimmer t-skeleton--kpi"></span>
                    </div>

                    <div class="t-chart-card__canvas">
                        <span class="t-skeleton t-shimmer t-skeleton--chart"></span>
                    </div>

                    <div class="t-skeleton-legend-row">
                        <span class="t-skeleton t-shimmer t-skeleton--legend"></span>
                        <span class="t-skeleton t-shimmer t-skeleton--legend"></span>
                    </div>
                </div>
            </UiWidgetCard>
        </template>

        <template v-else-if="state.failed">
            <UiWidgetCard
                :title="labels.title || ''"
                :widget-id="widget"
            >
                <UiEmptyState
                    :title="labels.errorTitle"
                    :description="labels.errorInfo"
                >
                    <template #actions>
                        <UiButton
                            variant="secondary"
                            size="sm"
                            @click="load()"
                        >{{ labels.retry }}</UiButton>
                    </template>
                </UiEmptyState>
            </UiWidgetCard>
        </template>

        <template v-else>
            <UiWidgetCard
                v-if="widget === 'over-all'"
                :title="labels.title"
                :widget-id="widget"
            >
                <div class="t-kpi-grid">
                    <UiDashboardCard
                        v-for="metric in metricCards"
                        :key="metric.key"
                        :label="metric.label"
                        :value="metric.value"
                        :progress="metric.progress"
                        :trend="trend"
                    />
                </div>
            </UiWidgetCard>

            <UiChartCard
                v-else-if="widget === 'revenue-stats'"
                :title="labels.title"
                :widget-id="widget"
                chart-type="bar"
                :labels="revenueChart.labels"
                :datasets="revenueChart.datasets"
                :options="{ indexAxis: 'y' }"
                :legend="revenueChart.legend"
                :table="revenueChart.table"
            >
                <template #summary>
                    <UiDashboardCard
                        :label="labels.won"
                        :value="won ? won.formatted_total : ''"
                        :progress="won ? won.progress : null"
                        tone="won"
                        :trend="trend"
                    />
                    <UiDashboardCard
                        :label="labels.lost"
                        :value="lost ? lost.formatted_total : ''"
                        :progress="lost ? lost.progress : null"
                        tone="lost"
                        :trend="trend"
                    />
                </template>
            </UiChartCard>

            <UiChartCard
                v-else-if="widget === 'total-leads'"
                :title="labels.title"
                :widget-id="widget"
                chart-type="bar"
                :labels="totalLeadsChart.labels"
                :datasets="totalLeadsChart.datasets"
                :legend="totalLeadsChart.legend"
                :table="totalLeadsChart.table"
                :empty="isEmpty"
                :empty-title="labels.emptyTitle"
                :empty-description="labels.emptyInfo"
                :empty-action-label="links.action || ''"
                :empty-action-url="links.index || ''"
            />

            <UiChartCard
                v-else-if="widget === 'revenue-by-sources'"
                :title="labels.title"
                :widget-id="widget"
                chart-type="doughnut"
                :labels="breakdownChart.labels"
                :datasets="breakdownChart.datasets"
                :options="{ cutout: '65%' }"
                :legend="breakdownChart.legend"
                :table="breakdownChart.table"
                :empty="isEmpty"
                :empty-title="labels.emptyTitle"
                :empty-description="labels.emptyInfo"
                :empty-action-label="links.action || ''"
                :empty-action-url="links.index || ''"
            />

            <UiChartCard
                v-else-if="widget === 'revenue-by-types'"
                :title="labels.title"
                :widget-id="widget"
                chart-type="doughnut"
                :labels="breakdownChart.labels"
                :datasets="breakdownChart.datasets"
                :options="{ cutout: '65%' }"
                :legend="breakdownChart.legend"
                :table="breakdownChart.table"
                :empty="isEmpty"
                :empty-title="labels.emptyTitle"
                :empty-description="labels.emptyInfo"
                :empty-action-label="links.action || ''"
                :empty-action-url="links.index || ''"
            />

            <UiChartCard
                v-else-if="widget === 'open-leads-by-states'"
                :title="labels.title"
                :widget-id="widget"
                chart-type="funnel"
                :labels="breakdownChart.labels"
                :datasets="breakdownChart.datasets"
                :options="{ indexAxis: 'y' }"
                :legend="breakdownChart.legend"
                :table="breakdownChart.table"
                :empty="isEmpty"
                :empty-title="labels.emptyTitle"
                :empty-description="labels.emptyInfo"
                :empty-action-label="links.action || ''"
                :empty-action-url="links.index || ''"
            />

            <UiWidgetCard
                v-else-if="widget === 'top-persons'"
                :title="labels.title"
                :widget-id="widget"
            >
                <UiEmptyState
                    v-if="isEmpty"
                    :title="labels.emptyTitle"
                    :description="labels.emptyInfo"
                >
                    <template #actions>
                        <a
                            :href="links.index || '#'"
                            class="t-btn t-btn--secondary t-btn--sm"
                        >{{ links.action }}</a>
                    </template>
                </UiEmptyState>

                <div
                    v-else
                    class="t-widget-table"
                    data-testid="data-table"
                >
                    <table class="t-data-table" data-testid="data-table.table">
                        <thead>
                            <tr>
                                <th
                                    v-for="(column, index) in labels.tableColumns"
                                    :key="index"
                                    scope="col"
                                >{{ column }}</th>
                            </tr>
                        </thead>

                        <tbody>
                            <tr
                                v-for="item in rows"
                                :key="item.id"
                                data-testid="data-table.row"
                            >
                                <td>
                                    <a
                                        :href="recordUrl(item.id)"
                                        class="t-data-table__name"
                                    >{{ item.name }}</a>

                                    <span
                                        v-if="emailsOf(item)"
                                        class="t-data-table__sub"
                                    >{{ emailsOf(item) }}</span>
                                </td>

                                <td class="t-data-table__num">{{ item.formatted_revenue }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </UiWidgetCard>

            <UiWidgetCard
                v-else-if="widget === 'top-selling-products'"
                :title="labels.title"
                :widget-id="widget"
            >
                <UiEmptyState
                    v-if="isEmpty"
                    :title="labels.emptyTitle"
                    :description="labels.emptyInfo"
                >
                    <template #actions>
                        <a
                            :href="links.index || '#'"
                            class="t-btn t-btn--secondary t-btn--sm"
                        >{{ links.action }}</a>
                    </template>
                </UiEmptyState>

                <div
                    v-else
                    class="t-widget-table"
                    data-testid="data-table"
                >
                    <table class="t-data-table" data-testid="data-table.table">
                        <thead>
                            <tr>
                                <th
                                    v-for="(column, index) in labels.tableColumns"
                                    :key="index"
                                    scope="col"
                                >{{ column }}</th>
                            </tr>
                        </thead>

                        <tbody>
                            <tr
                                v-for="item in rows"
                                :key="item.id"
                                data-testid="data-table.row"
                            >
                                <td>
                                    <a
                                        :href="recordUrl(item.id)"
                                        class="t-data-table__name"
                                    >{{ item.name }}</a>
                                </td>

                                <td class="t-data-table__num">{{ item.formatted_price }}</td>

                                <td class="t-data-table__num">{{ item.formatted_revenue }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </UiWidgetCard>
        </template>
    </div>
</template>
