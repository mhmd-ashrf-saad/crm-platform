<script setup>
import { computed } from 'vue';
import UiIcon from './UiIcon.vue';
import RecordTableCell from './RecordTableCell.vue';
import RecordTableCheckboxCell from './RecordTableCheckboxCell.vue';

const props = defineProps({
    record: { type: Object, required: true },
    columns: { type: Array, default: () => [] },
    identityIndex: { type: String, default: '' },
    gridTemplate: { type: String, required: true },
    selected: { type: Boolean, default: false },
    actions: { type: Array, default: () => [] },
    labels: { type: Object, default: () => ({}) },
});

const emit = defineEmits(['toggle', 'action']);

const ACTION_ICONS = {
    'icon-delete': 'trash',
    'icon-edit': 'edit',
    'icon-eye': 'eye',
    'icon-mail': 'mail',
};

const rowId = computed(() => props.record?.id ?? '');

function iconFor(action) {
    return ACTION_ICONS[action.icon] || '';
}
</script>

<template>
    <div
        class="t-datagrid__row row"
        data-testid="datagrid.row"
        :class="{ 't-datagrid__row--selected': selected }"
        role="row"
        :aria-selected="selected ? 'true' : 'false'"
        :style="{ '--t-grid-template': gridTemplate }"
        :data-row-id="rowId"
    >
        <RecordTableCheckboxCell
            :checked="selected"
            :label="labels.selectRecord"
            @toggle="emit('toggle', record)"
        />

        <RecordTableCell
            v-for="column in columns"
            :key="column.index"
            :value="record[column.index]"
            :column="column"
            :is-identity="column.index === identityIndex"
            :labels="labels"
        />

        <div v-if="actions.length" class="t-datagrid__cell t-datagrid__actions-cell" data-testid="datagrid.actions-cell" role="gridcell">
            <span
                v-for="action in actions"
                :key="action.index || action.title"
                role="button"
                tabindex="0"
                class="t-datagrid__action cursor-pointer"
                :data-testid="'datagrid.action.' + (action.index || (action.icon === 'icon-edit' ? 'edit' : (action.icon === 'icon-delete' ? 'delete' : (action.icon || action.title))))"
                :data-action="action.icon || action.index || action.title"
                :class="[action.icon, { 't-datagrid__action--labelled': ! iconFor(action) }]"
                :title="action.title"
                :aria-label="action.title"
                @click="emit('action', action)"
                @keydown.enter.prevent="emit('action', action)"
                @keydown.space.prevent="emit('action', action)"
            >
                <UiIcon v-if="iconFor(action)" :name="iconFor(action)" :size="16" :stroke-width="1.8" />
                <template v-else>{{ action.title }}</template>
            </span>
        </div>
    </div>
</template>
