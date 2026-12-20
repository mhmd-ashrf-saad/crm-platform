<script setup>
defineProps({
    columns: { type: Array, default: () => [] },
    rows: { type: Array, default: () => [] },
    rowKey: { type: String, default: 'id' },
    caption: { type: String, default: '' },
    emptyText: { type: String, default: '' },
});
</script>

<template>
    <div class="t-data-table-wrap">
        <table class="t-data-table">
            <caption v-if="caption" class="t-data-table__caption">{{ caption }}</caption>
            <thead>
                <tr>
                    <th
                        v-for="column in columns"
                        :key="column.key"
                        scope="col"
                        :class="column.align ? `t-align-${column.align}` : null"
                    >
                        {{ column.label }}
                    </th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="(row, rowIndex) in rows" :key="row[rowKey] ?? rowIndex">
                    <td
                        v-for="column in columns"
                        :key="column.key"
                        :class="column.align ? `t-align-${column.align}` : null"
                    >
                        <slot :name="`cell-${column.key}`" :row="row" :value="row[column.key]">
                            {{ row[column.key] }}
                        </slot>
                    </td>
                </tr>
                <tr v-if="!rows.length">
                    <td :colspan="columns.length" class="t-data-table__empty">
                        {{ emptyText }}
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</template>
