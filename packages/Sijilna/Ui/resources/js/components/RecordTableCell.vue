<script setup>
import { computed } from 'vue';
import { renderCell } from '../lib/cells.js';

const props = defineProps({
    value: { default: null },
    column: { type: Object, required: true },
    isIdentity: { type: Boolean, default: false },
    labels: { type: Object, default: () => ({}) },
});

const html = computed(() => renderCell(props.value, props.column, props.labels));
</script>

<template>
    <div
        class="t-datagrid__cell"
        data-testid="datagrid.cell"
        :data-column-index="column.index"
        :class="{ 't-datagrid__identity-cell': isIdentity }"
        role="gridcell"
    >
        <span class="t-datagrid__cell-value" v-html="html"></span>
    </div>
</template>
