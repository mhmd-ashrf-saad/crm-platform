<script setup>
import { computed } from 'vue';
import UiGlyph from './UiGlyph.vue';

const props = defineProps({
    lead: { type: Object, required: true },
    fields: { type: Object, default: () => ({}) },
    labels: { type: Object, default: () => ({}) },
    viewUrl: { type: String, required: true },
    canPrev: { type: Boolean, default: false },
    canNext: { type: Boolean, default: false },
    dragging: { type: Boolean, default: false },
    lifted: { type: Boolean, default: false },
});
const emit = defineEmits(['dragstart', 'dragend', 'move-prev', 'move-next']);

const tagTextColor = {
    '#FEE2E2': '#DC2626',
    '#FFEDD5': '#EA580C',
    '#FEF3C7': '#D97706',
    '#FEF9C3': '#CA8A04',
    '#ECFCCB': '#65A30D',
    '#DCFCE7': '#16A34A',
};

const initials = computed(() => {
    const name = props.lead.person?.name || '';

    return name
        .split(/\s+/)
        .filter(Boolean)
        .slice(0, 2)
        .map((part) => part[0])
        .join('')
        .toUpperCase();
});

const rottenDays = computed(() => Math.max(0, Math.trunc(Number(props.lead.rotten_days) || 0)));

const rottenLabel = computed(() => (props.labels.rottenDays || '')
    .replace(':days', String(rottenDays.value))
    .replace('replaceDays', String(rottenDays.value)));

function isRtl() {
    return document.documentElement.getAttribute('dir') === 'rtl';
}

function onKeydown(event) {
    if (!event.altKey) {
        return;
    }

    const nextKey = isRtl() ? 'ArrowLeft' : 'ArrowRight';
    const prevKey = isRtl() ? 'ArrowRight' : 'ArrowLeft';

    if (event.key === nextKey && props.canNext) {
        event.preventDefault();
        emit('move-next');
    }

    if (event.key === prevKey && props.canPrev) {
        event.preventDefault();
        emit('move-prev');
    }
}
</script>

<template>
    <div class="t-record-board__card-wrap">
        <div class="t-record-board__card-shell">
            <a
                :href="viewUrl"
                class="t-record-board__card"
                data-testid="record-board.card"
                :data-lead-id="lead.id"
                :class="{ 't-record-board__card--dragging': dragging, 't-record-board__card--lifted': lifted }"
                draggable="true"
                @dragstart="$emit('dragstart', $event)"
                @dragend="$emit('dragend', $event)"
                @keydown="onKeydown"
            >
                <div v-if="fields.contactPerson && lead.person" class="t-record-board__card-head">
                    <div class="t-record-board__person">
                        <span class="t-avatar" aria-hidden="true">{{ initials }}</span>
                        <span class="t-record-board__person-copy">
                            <span class="t-record-board__person-name">{{ lead.person.name }}</span>
                            <span v-if="lead.person.organization" class="t-record-board__person-org">
                                {{ lead.person.organization.name }}
                            </span>
                        </span>
                    </div>
                    <span
                        v-if="fields.rottenDays && rottenDays > 0"
                        class="t-record-board__rotten"
                        :title="rottenLabel"
                    >
                        <UiGlyph name="clock" :size="12" />
                        {{ rottenDays }}
                    </span>
                </div>

                <p class="t-record-board__card-title">{{ lead.title }}</p>

                <div class="t-record-board__chips">
                    <span v-if="fields.assignedUser && lead.user" class="t-record-board__chip">
                        <UiGlyph name="user" :size="12" />
                        {{ lead.user.name }}
                    </span>
                    <span v-if="fields.leadValue" class="t-record-board__chip">
                        {{ lead.formatted_lead_value }}
                    </span>
                    <span v-if="fields.source && lead.source" class="t-record-board__chip">
                        {{ lead.source.name }}
                    </span>
                    <span v-if="fields.type && lead.type" class="t-record-board__chip">
                        {{ lead.type.name }}
                    </span>
                    <template v-if="fields.tags">
                        <span
                            v-for="tag in lead.tags || []"
                            :key="tag.id"
                            class="t-record-board__chip"
                            :style="{ backgroundColor: tag.color, color: tagTextColor[tag.color] || '#fff' }"
                        >
                            {{ tag.name }}
                        </span>
                    </template>
                </div>
            </a>

            <div class="t-record-board__card-tools">
                <button
                    v-if="canPrev"
                    type="button"
                    class="t-icon-btn t-icon-btn--sm"
                    data-testid="record-board.card.move-prev"
                    :aria-label="labels.movePrev"
                    :title="labels.movePrev"
                    @click="$emit('move-prev')"
                >
                    <UiGlyph name="chevron-left" :size="14" directional />
                </button>
                <button
                    v-if="canNext"
                    type="button"
                    class="t-icon-btn t-icon-btn--sm"
                    data-testid="record-board.card.move-next"
                    :aria-label="labels.moveNext"
                    :title="labels.moveNext"
                    @click="$emit('move-next')"
                >
                    <UiGlyph name="chevron-right" :size="14" directional />
                </button>
            </div>
        </div>
    </div>
</template>
