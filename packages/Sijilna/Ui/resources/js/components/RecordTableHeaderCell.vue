<script setup>
import { computed } from 'vue';
import UiIcon from './UiIcon.vue';

const props = defineProps({
    column: { type: Object, required: true },
    active: { type: Boolean, default: false },
    order: { type: String, default: null },
    isIdentity: { type: Boolean, default: false },
    labels: { type: Object, default: () => ({}) },
});

const emit = defineEmits(['sort']);

const sortState = computed(() => {
    if (! props.active) {
        return 'none';
    }

    return props.order === 'desc' ? 'descending' : 'ascending';
});

function onSort() {
    if (props.column.sortable) {
        emit('sort', props.column);
    }
}
</script>

<template>
    <div
        class="t-datagrid__head-cell"
        data-testid="datagrid.head-cell"
        :data-column-index="column.index"
        :class="{ 't-datagrid__identity-head': isIdentity, 't-datagrid__head-cell--sortable': column.sortable }"
        role="columnheader"
        :aria-sort="sortState"
    >
        <button
            v-if="column.sortable"
            type="button"
            class="t-datagrid__sort"
            data-testid="datagrid.sort"
            @click="onSort"
        >
            <span class="t-datagrid__head-label" data-testid="datagrid.head-label" v-html="column.label"></span>
            <UiIcon
                v-if="active"
                :name="order === 'desc' ? 'arrow-down' : 'arrow-up'"
                :size="12"
                :stroke-width="2"
            />
            <span v-if="active" class="t-datagrid__sort-hint">{{ order === 'desc' ? labels.sortedDescending : labels.sortedAscending }}</span>
        </button>
        <span v-else class="t-datagrid__head-label" data-testid="datagrid.head-label" v-html="column.label"></span>
    </div>
</template>
