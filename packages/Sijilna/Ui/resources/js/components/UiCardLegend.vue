<script setup>
defineProps({
    items: { type: Array, default: () => [] },
});
</script>

<template>
    <ul
        v-if="items.length"
        class="t-chart-legend"
    >
        <li
            v-for="(item, index) in items"
            :key="item.key || index"
            class="t-chart-legend__item"
        >
            <span
                class="t-chart-legend__swatch"
                :style="{ backgroundColor: `var(${item.color})` }"
                aria-hidden="true"
            ></span>

            <span class="t-chart-legend__label">{{ item.label }}</span>

            <span
                v-if="item.value !== undefined && item.value !== null && item.value !== ''"
                class="t-chart-legend__value"
            >{{ item.value }}</span>
        </li>
    </ul>
</template>
