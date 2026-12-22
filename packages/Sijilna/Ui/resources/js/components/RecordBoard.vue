<script setup>
import { computed } from 'vue';
import RecordBoardColumn from './RecordBoardColumn.vue';

const props = defineProps({
    stages: { type: Array, default: () => [] },
    fields: { type: Object, default: () => ({}) },
    labels: { type: Object, default: () => ({}) },
    viewUrlTemplate: { type: String, required: true },
    createUrl: { type: String, default: '' },
    permissions: { type: Object, default: () => ({}) },
    draggingId: { type: [Number, String], default: null },
    pendingStageId: { type: [Number, String], default: null },
    loadingMoreStageId: { type: [Number, String], default: null },
});
const emit = defineEmits(['dragstart', 'dragend', 'drop', 'move-lead', 'load-more']);

const totalAmount = computed(() =>
    props.stages.reduce((sum, stage) => sum + Number(stage.lead_value || 0), 0)
);

const movable = computed(() => props.stages.filter((stage) => !['won', 'lost'].includes(stage.code)));
</script>

<template>
    <div class="t-record-board" data-testid="record-board" role="list">
        <RecordBoardColumn
            v-for="stage in stages"
            :key="stage.id"
            role="listitem"
            :stage="stage"
            :leads="stage.leads?.data || []"
            :fields="fields"
            :labels="labels"
            :view-url-template="viewUrlTemplate"
            :create-url="createUrl"
            :permissions="permissions"
            :total-amount="totalAmount"
            :pending="pendingStageId === stage.id"
            :dragging-id="draggingId"
            :can-move-prev="movable.findIndex((item) => item.id === stage.id) > 0"
            :can-move-next="movable.findIndex((item) => item.id === stage.id) >= 0 && movable.findIndex((item) => item.id === stage.id) < movable.length - 1"
            :loading-more="loadingMoreStageId === stage.id"
            @dragstart="$emit('dragstart', $event)"
            @dragend="$emit('dragend')"
            @drop="$emit('drop', $event)"
            @move-lead="$emit('move-lead', $event)"
            @load-more="$emit('load-more', $event)"
        />
    </div>
</template>
