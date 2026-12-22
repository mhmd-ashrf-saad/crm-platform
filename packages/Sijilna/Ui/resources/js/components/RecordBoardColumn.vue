<script setup>
import { ref } from 'vue';
import RecordBoardCard from './RecordBoardCard.vue';
import UiGlyph from './UiGlyph.vue';

const props = defineProps({
    stage: { type: Object, required: true },
    leads: { type: Array, default: () => [] },
    fields: { type: Object, default: () => ({}) },
    labels: { type: Object, default: () => ({}) },
    viewUrlTemplate: { type: String, required: true },
    createUrl: { type: String, default: '' },
    permissions: { type: Object, default: () => ({}) },
    totalAmount: { type: Number, default: 0 },
    pending: { type: Boolean, default: false },
    draggingId: { type: [Number, String], default: null },
    canMovePrev: { type: Boolean, default: false },
    canMoveNext: { type: Boolean, default: false },
    loadingMore: { type: Boolean, default: false },
});
const emit = defineEmits(['dragstart', 'dragend', 'drop', 'move-lead', 'load-more']);

const over = ref(false);

function onDragOver(event) {
    if (event.dataTransfer) {
        event.dataTransfer.dropEffect = 'move';
    }

    over.value = true;
}

function onDragLeave(event) {
    if (!event.currentTarget.contains(event.relatedTarget)) {
        over.value = false;
    }
}

function onDrop() {
    over.value = false;
    emit('drop', props.stage);
}
</script>

<template>
    <section
        class="t-record-board__column"
        data-testid="record-board.column"
        :class="{ 't-record-board__column--over': over, 't-record-board__column--pending': pending }"
        :aria-label="stage.name"
        :data-stage-id="stage.id"
        @dragover.prevent="onDragOver"
        @dragleave="onDragLeave"
        @drop.prevent="onDrop"
    >
        <header class="t-record-board__header">
            <div class="t-record-board__title-row">
                <div class="t-record-board__title-group">
                    <h2 class="t-record-board__title">{{ stage.name }}</h2>
                    <span class="t-record-board__count">{{ stage.count ?? leads.length }}</span>
                </div>

                <a
                    v-if="permissions.create && createUrl"
                    :href="createUrl + '?stage_id=' + stage.id"
                    class="t-icon-btn t-icon-btn--sm"
                    data-testid="record-board.create"
                    :aria-label="labels.createLead"
                    :title="labels.createLead"
                    target="_blank"
                    rel="noopener"
                >
                    <UiGlyph name="plus" :size="16" />
                </a>
            </div>

            <div class="t-record-board__meta">
                <span>{{ stage.formatted_lead_value }}</span>
                <div class="t-record-board__progress" aria-hidden="true">
                    <div
                        class="t-record-board__progress-bar"
                        :style="{ width: totalAmount > 0 ? Math.min(100, (Number(stage.lead_value) / totalAmount) * 100) + '%' : '0%' }"
                    ></div>
                </div>
            </div>
        </header>

        <div
            class="t-record-board__cards"
            :data-stage-list="stage.id"
            @scroll.passive="$emit('load-more', { stage, event: $event })"
        >
            <RecordBoardCard
                v-for="lead in leads"
                :key="lead.id"
                :lead="lead"
                :fields="fields"
                :labels="labels"
                :view-url="viewUrlTemplate.replace('__LEAD_ID__', String(lead.id))"
                :can-prev="canMovePrev"
                :can-next="canMoveNext"
                :dragging="draggingId === lead.id"
                :lifted="draggingId === lead.id"
                @dragstart="$emit('dragstart', { event: $event, lead, stage })"
                @dragend="$emit('dragend')"
                @move-prev="$emit('move-lead', { lead, stage, direction: -1 })"
                @move-next="$emit('move-lead', { lead, stage, direction: 1 })"
            />

            <div v-if="!leads.length" class="t-record-board__empty" data-testid="record-board.empty">
                <p class="t-record-board__empty-title">{{ labels.emptyTitle }}</p>
                <p class="t-record-board__empty-text">{{ labels.emptyDescription }}</p>
                <a
                    v-if="permissions.create && createUrl"
                    :href="createUrl + '?stage_id=' + stage.id"
                    class="t-btn t-btn--secondary t-btn--sm"
                    target="_blank"
                    rel="noopener"
                >
                    {{ labels.createLead }}
                </a>
            </div>

            <div v-if="loadingMore" class="t-record-board__load-more" aria-hidden="true">
                <span class="t-skeleton" style="width: 60%; height: 12px"></span>
            </div>
        </div>
    </section>
</template>
