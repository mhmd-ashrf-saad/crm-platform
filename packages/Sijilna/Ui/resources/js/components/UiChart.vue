<script setup>
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { colorForToken, resolveChartTheme } from '../lib/chartTheme.js';

const props = defineProps({
    type: { type: String, default: 'bar' },
    labels: { type: Array, default: () => [] },
    datasets: { type: Array, default: () => [] },
    options: { type: Object, default: () => ({}) },
    ariaLabel: { type: String, default: '' },
    table: { type: Object, default: null },
    testid: { type: String, default: 'chart' },
});

const canvasEl = ref(null);
const theme = ref(resolveChartTheme());
let chart = null;
let observer = null;
let cancelled = false;

function paletteFor(dataset, index) {
    if (Array.isArray(dataset.colors) && dataset.colors.length) {
        return dataset.colors.map((token) => colorForToken(theme.value, token));
    }

    if (props.type === 'doughnut' || props.type === 'pie' || props.type === 'funnel') {
        return (dataset.data || []).map((_, sliceIndex) =>
            colorForToken(theme.value, `--sijilna-ui-chart-${(sliceIndex % 8) + 1}`)
        );
    }

    return [colorForToken(theme.value, dataset.color || `--sijilna-ui-chart-${(index % 8) + 1}`)];
}

function builtDatasets() {
    const isCircular = props.type === 'doughnut' || props.type === 'pie';

    return props.datasets.map((dataset, index) => {
        const colors = paletteFor(dataset, index);
        const data = dataset.data || [];
        const perPoint = Array.isArray(dataset.colors) && dataset.colors.length > 1 && dataset.colors.length === data.length;
        const fill = isCircular || props.type === 'funnel' || perPoint ? colors : colors[0];

        const built = {
            label: dataset.label || '',
            data: dataset.data || [],
            backgroundColor: fill,
            borderColor: isCircular ? colors : 'transparent',
            borderWidth: 0,
            hoverBackgroundColor: fill,
        };

        if (dataset.barThickness !== undefined) {
            built.barThickness = dataset.barThickness;
        }

        return built;
    });
}

function axis(extra = {}) {
    const font = theme.value.font;

    return {
        beginAtZero: true,
        grid: { color: theme.value.grid, drawTicks: false },
        border: { display: false },
        ticks: {
            color: theme.value.text,
            font: { family: font.family, size: font.size, weight: font.weight },
        },
        ...extra,
    };
}

function builtOptions() {
    const font = theme.value.font;
    const isCircular = props.type === 'doughnut' || props.type === 'pie';

    const options = {
        responsive: true,
        maintainAspectRatio: false,
        animation: false,
        color: theme.value.text,
        font: { family: font.family, size: font.size, weight: font.weight },
        plugins: {
            legend: { display: false },
            tooltip: {
                backgroundColor: theme.value.textStrong,
                titleColor: theme.value.grid,
                bodyColor: theme.value.grid,
            },
        },
        ...props.options,
    };

    if (! isCircular) {
        options.scales = {
            x: axis(),
            y: axis(),
            ...(props.options.scales || {}),
        };
    }

    return options;
}

function chartReady() {
    if (! window.Chart) {
        return false;
    }

    if (props.type !== 'funnel') {
        return true;
    }

    return Boolean(window.Chart.registry && window.Chart.registry.controllers && window.Chart.registry.controllers.items.funnel);
}

function waitForChart(timeout = 4000) {
    return new Promise((resolve) => {
        const started = performance.now();

        const check = () => {
            if (chartReady() || cancelled) {
                resolve(chartReady());

                return;
            }

            if (performance.now() - started > timeout) {
                resolve(false);

                return;
            }

            window.setTimeout(check, 50);
        };

        check();
    });
}

async function createChart() {
    if (! canvasEl.value || chart) {
        return;
    }

    const ready = await waitForChart();

    if (! ready || cancelled || ! canvasEl.value) {
        return;
    }

    theme.value = resolveChartTheme();

    chart = new window.Chart(canvasEl.value, {
        type: props.type,
        data: { labels: props.labels, datasets: builtDatasets() },
        options: builtOptions(),
    });
}

function refresh() {
    theme.value = resolveChartTheme();

    if (! chart) {
        return;
    }

    chart.data.labels = props.labels;
    chart.data.datasets = builtDatasets();
    chart.options = builtOptions();
    chart.update('none');
}

watch(
    () => [props.labels, props.datasets, props.options, props.type],
    () => refresh(),
    { deep: true }
);

onMounted(() => {
    theme.value = resolveChartTheme();
    createChart();

    observer = new MutationObserver(() => refresh());
    observer.observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });

    if (window.emitter && typeof window.emitter.on === 'function') {
        window.emitter.on('change-theme', refresh);
    }
});

onBeforeUnmount(() => {
    cancelled = true;

    if (chart) {
        chart.destroy();
        chart = null;
    }

    if (observer) {
        observer.disconnect();
        observer = null;
    }

    if (window.emitter && typeof window.emitter.off === 'function') {
        window.emitter.off('change-theme', refresh);
    }
});
</script>

<template>
    <div class="t-chart" :data-testid="testid">
        <canvas
            ref="canvasEl"
            :data-testid="testid + '.canvas'"
            role="img"
            :aria-label="ariaLabel"
            :data-chart-type="type"
        ></canvas>

        <table
            v-if="table && table.columns && table.rows && table.rows.length"
            class="t-sr-only"
            :data-testid="testid + '.table'"
        >
            <caption>{{ ariaLabel }}</caption>

            <thead>
                <tr>
                    <th
                        v-for="(column, columnIndex) in table.columns"
                        :key="columnIndex"
                        scope="col"
                    >{{ column }}</th>
                </tr>
            </thead>

            <tbody>
                <tr
                    v-for="(row, rowIndex) in table.rows"
                    :key="rowIndex"
                >
                    <td
                        v-for="(cell, cellIndex) in row"
                        :key="cellIndex"
                    >{{ cell }}</td>
                </tr>
            </tbody>
        </table>
    </div>
</template>
