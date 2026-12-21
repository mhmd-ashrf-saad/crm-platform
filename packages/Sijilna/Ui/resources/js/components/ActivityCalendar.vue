<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref } from 'vue';
import VueCal from 'vue-cal';
import 'vue-cal/dist/vuecal.css';
import 'vue-cal/dist/i18n/ar.es.js';
import 'vue-cal/dist/i18n/en.es.js';
import 'vue-cal/dist/i18n/fa.es.js';
import 'vue-cal/dist/i18n/tr.es.js';
import UiIcon from './UiIcon.vue';
import UiButton from './UiButton.vue';
import UiSpinner from './UiSpinner.vue';

const props = defineProps({
    src: { type: String, required: true },
    updateUrl: { type: String, required: true },
    locale: { type: String, default: 'en' },
    dir: { type: String, default: 'ltr' },
    labels: { type: Object, default: () => ({}) },
    csrf: { type: String, default: '' },
    initialView: { type: String, default: 'week' },
});

const calendar = ref(null);
const bodyRef = ref(null);
const cellRange = ref({ first: null, last: null });
const events = ref([]);
const loading = ref(false);
const theme = ref(document.documentElement.classList.contains('dark') ? 'dark' : 'light');
const activeView = ref(props.initialView);
const range = ref({ start: null, end: null });
const dragPreview = ref({ visible: false, x: 0, y: 0, title: '', currentLabel: '', targetLabel: '', actionLabel: '' });

let resizeContext = null;
let cellObserver = null;
let ariaFrame = null;
let lastViewRange = null;
let isUpdating = false;

const PALETTE = ['#4F46E5', '#0E7490', '#B45309', '#BE123C', '#15803D', '#6D28D9', '#0369A1'];

const VIEWS = [
    { id: 'day', label: props.labels.day || 'Day', icon: 'calendar' },
    { id: 'week', label: props.labels.week || 'Week', icon: 'calendar' },
    { id: 'month', label: props.labels.month || 'Month', icon: 'calendar' },
];

function hashColor(seed) {
    let hash = 0;

    for (let i = 0; i < seed.length; i += 1) {
        hash = ((hash << 5) - hash + seed.charCodeAt(i)) | 0;
    }

    return PALETTE[Math.abs(hash) % PALETTE.length];
}

function pad(value) {
    return String(value).padStart(2, '0');
}

function formatDateTime(date) {
    return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())} ${pad(date.getHours())}:${pad(date.getMinutes())}:${pad(date.getSeconds())}`;
}

function formatTime(value) {
    const date = new Date(value);

    if (Number.isNaN(date.getTime())) {
        return '';
    }

    return `${pad(date.getHours())}:${pad(date.getMinutes())}`;
}

function formatDayTime(date) {
    return new Intl.DateTimeFormat(props.locale === 'ar' ? 'ar-EG-u-nu-latn' : 'en-GB', {
        day: 'numeric',
        month: 'short',
        hour: '2-digit',
        minute: '2-digit',
        hour12: false,
    }).format(date);
}

const rangeLabel = computed(() => {
    if (! range.value.start || ! range.value.end) {
        return '';
    }


    const formatter = new Intl.DateTimeFormat(props.locale === 'ar' ? 'ar-EG-u-nu-latn' : 'en-GB', {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    });

    const start = new Date(range.value.start);
    const end = new Date(range.value.end);

    if (Number.isNaN(start.getTime()) || Number.isNaN(end.getTime())) {
        return '';
    }

    if (start.toDateString() === end.toDateString()) {
        return formatter.format(start);
    }

    return `${formatter.format(start)} – ${formatter.format(end)}`;
});

function processEvents(items) {
    const segments = [];

    (items || []).forEach((event) => {
        const start = new Date(event.start);
        const end = new Date(event.end || event.start);

        if (Number.isNaN(start.getTime())) {
            return;
        }

        const safeEnd = Number.isNaN(end.getTime()) || end < start ? new Date(start.getTime() + 30 * 60000) : end;
        const startDay = new Date(start.getFullYear(), start.getMonth(), start.getDate());
        const endDay = new Date(safeEnd.getFullYear(), safeEnd.getMonth(), safeEnd.getDate());

        if (startDay.getTime() === endDay.getTime()) {
            segments.push({ ...event, start: formatDateTime(start), end: formatDateTime(safeEnd), _originalStart: event.start, _originalEnd: event.end });
        } else {
            const cursor = new Date(startDay);

            while (cursor.getTime() <= endDay.getTime()) {
                const y = cursor.getFullYear();
                const m = cursor.getMonth();
                const d = cursor.getDate();
                const segStart = cursor.getTime() === startDay.getTime()
                    ? new Date(y, m, d, start.getHours(), start.getMinutes())
                    : new Date(y, m, d, 0, 0);
                const segEnd = cursor.getTime() === endDay.getTime()
                    ? new Date(y, m, d, safeEnd.getHours(), safeEnd.getMinutes())
                    : new Date(y, m, d, 23, 59);

                segments.push({ ...event, start: formatDateTime(segStart), end: formatDateTime(segEnd), _originalStart: event.start, _originalEnd: event.end });
                cursor.setDate(cursor.getDate() + 1);
            }
        }
    });

    return segments.map((event) => {
        const duration = new Date(event.end) - new Date(event.start);

        return {
            ...event,
            _bgColor: hashColor(String(event.id ?? event.title ?? '')),
            background: false,
            _isShort: Number.isFinite(duration) && duration >= 0 && duration < 30 * 60 * 1000,
            class: event.class || '',
        };
    });
}

async function getActivities({ startDate, endDate } = {}) {
    if (! startDate || ! endDate) {
        return;
    }

    lastViewRange = { startDate, endDate };
    range.value = { start: startDate, end: endDate };
    loading.value = true;

    const url = new URL(props.src, window.location.origin);

    url.searchParams.set('view_type', 'calendar');
    url.searchParams.set('startDate', new Date(startDate).toLocaleDateString('en-US'));
    url.searchParams.set('endDate', new Date(endDate).toLocaleDateString('en-US'));

    try {
        const response = await fetch(url.toString(), {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
        });

        if (! response.ok) {
            throw new Error(`Request failed (${response.status})`);
        }

        const payload = await response.json();

        events.value = processEvents(payload.activities || []);
    } catch (error) {
        events.value = [];
    } finally {
        loading.value = false;
    }
}

function goToActivity(event) {
    if (event?.id) {
        window.location.href = `${props.updateUrl}/${event.id}`;
    }
}

function previous() {
    calendar.value?.previous();
}

function next() {
    calendar.value?.next();
}

function today() {
    calendar.value?.switchView(activeView.value, new Date());
}

function setView(id) {
    activeView.value = id;
    calendar.value?.switchView(id, range.value.start ? new Date(range.value.start) : new Date());
}

function scheduleA11y() {
    if (ariaFrame) {
        cancelAnimationFrame(ariaFrame);
    }

    ariaFrame = requestAnimationFrame(() => {
        ariaFrame = null;
        applyA11y();
    });
}

function ensureCellObserver() {
    if (cellObserver || ! bodyRef.value) {
        return;
    }

    cellObserver = new MutationObserver(scheduleA11y);
    cellObserver.observe(bodyRef.value, { childList: true, subtree: true });
}

function applyA11y() {
    const root = bodyRef.value?.querySelector(".vuecal");

    if (! root) {
        return;
    }

    root.setAttribute("role", "grid");
    root.setAttribute("aria-label", props.labels.label || "Calendar");

    bodyRef.value.querySelectorAll(".vuecal__weekdays-headings").forEach((row) => row.setAttribute("role", "row"));
    bodyRef.value.querySelectorAll(".vuecal__heading").forEach((heading) => heading.setAttribute("role", "columnheader"));

    const start = new Date(range.value.start || Date.now());
    const first = new Date(start.getFullYear(), start.getMonth(), start.getDate());

    if (activeView.value === "month") {
        const offset = (first.getDay() + 6) % 7;
        first.setDate(first.getDate() - offset);
    }

    const formatter = new Intl.DateTimeFormat(props.locale === "ar" ? "ar-EG-u-nu-latn" : "en-GB", {
        weekday: "long",
        day: "numeric",
        month: "long",
        year: "numeric",
    });


    bodyRef.value.querySelectorAll(".vuecal__cell").forEach((cell, index) => { 
        cell.setAttribute("role", "gridcell");
        cell.setAttribute("aria-label", formatter.format(new Date(first.getFullYear(), first.getMonth(), first.getDate() + index)));
    });
}

function onViewChange(params) {
    activeView.value = params.view || activeView.value;
    cellRange.value = { first: params.firstCellDate ?? null, last: params.lastCellDate ?? null };

    getActivities({ startDate: params.startDate, endDate: params.endDate }).finally(() => nextTick(applyA11y));
    ensureCellObserver();
}

function beginResize(domEvent, event, mode) {
    if (! event?.id || ! event?._originalStart || ! event?._originalEnd || isUpdating) {
        return;
    }

    const fullStart = new Date(event._originalStart);
    const fullEnd = new Date(event._originalEnd);

    if (Number.isNaN(fullStart.getTime()) || Number.isNaN(fullEnd.getTime())) {
        return;
    }

    resizeContext = {
        id: event.id,
        mode,
        originalStart: fullStart,
        originalEnd: fullEnd,
        nextValue: null,
    };

    dragPreview.value = {
        visible: true,
        x: domEvent.clientX,
        y: domEvent.clientY,
        title: event.title || 'Activity',
        currentLabel: `${formatDayTime(fullStart)} – ${formatDayTime(fullEnd)}`,
        targetLabel: '',
        actionLabel: mode === 'start' ? props.labels.dragStart || 'Drag to change start time' : props.labels.dragEnd || 'Drag to change end time',
    };

    document.body.style.cursor = 'ns-resize';
    document.body.style.userSelect = 'none';
    window.addEventListener('mousemove', onResizeMove);
    window.addEventListener('mouseup', onResizeEnd);
}

function slotDateFromPoint(clientX, clientY) {
    const cal = calendar.value;

    if (! lastViewRange?.startDate || ! cal) {
        return null;
    }

    const el = cal.cellsEl || cal.$el?.querySelector('.vue-cal__bg');

    if (! el) {
        return null;
    }

    const rect = el.getBoundingClientRect();

    if (clientX < rect.left - 20 || clientX > rect.right + 20 || clientY < rect.top - 20 || clientY > rect.bottom + 20) {
        return null;
    }

    const timeStep = cal.timeStep ?? cal.$props?.timeStep ?? 60;
    const timeCellHeight = cal.timeCellHeight ?? cal.$props?.timeCellHeight ?? 40;
    const timeFrom = cal.timeFrom ?? cal.$props?.timeFrom ?? 0;

    const viewStart = new Date(lastViewRange.startDate);
    const dayIndex = Math.max(0, Math.min(6, Math.floor((clientX - rect.left) / (rect.width / 7))));
    const minutesFromTop = Math.max(0, (clientY - rect.top) / timeCellHeight) * timeStep;
    const totalMinutes = Math.round((timeFrom + minutesFromTop) / 15) * 15;

    const day = new Date(viewStart);

    day.setDate(day.getDate() + (props.dir === 'rtl' ? 6 - dayIndex : dayIndex));
    day.setHours(Math.floor(totalMinutes / 60), totalMinutes % 60, 0, 0);

    return day;
}

function onResizeMove(domEvent) {
    if (! resizeContext) {
        return;
    }

    dragPreview.value.x = domEvent.clientX;
    dragPreview.value.y = domEvent.clientY;

    const slot = slotDateFromPoint(domEvent.clientX, domEvent.clientY);

    if (! slot) {
        dragPreview.value.targetLabel = '';

        return;
    }

    const ctx = resizeContext;

    if (ctx.mode === 'start') {
        const clamped = new Date(Math.min(slot.getTime(), ctx.originalEnd.getTime() - 15 * 60000));

        ctx.nextValue = clamped;
        dragPreview.value.targetLabel = `${formatDayTime(clamped)} – ${formatDayTime(ctx.originalEnd)}`;
    } else {
        const clamped = new Date(Math.max(slot.getTime(), ctx.originalStart.getTime() + 15 * 60000));

        ctx.nextValue = clamped;
        dragPreview.value.targetLabel = `${formatDayTime(ctx.originalStart)} – ${formatDayTime(clamped)}`;
    }
}

function onResizeEnd() {
    window.removeEventListener('mousemove', onResizeMove);
    window.removeEventListener('mouseup', onResizeEnd);
    document.body.style.cursor = '';
    document.body.style.userSelect = '';

    const ctx = resizeContext;

    resizeContext = null;
    dragPreview.value.visible = false;

    if (! ctx?.nextValue) {
        return;
    }

    const start = ctx.mode === 'start' ? ctx.nextValue : ctx.originalStart;
    const end = ctx.mode === 'end' ? ctx.nextValue : ctx.originalEnd;

    if (start.getTime() === ctx.originalStart.getTime() && end.getTime() === ctx.originalEnd.getTime()) {
        return;
    }

    persistTimelineUpdate(ctx.id, start, end);
}

async function persistTimelineUpdate(id, start, end) {
    if (isUpdating) {
        return;
    }

    isUpdating = true;

    try {
        const response = await fetch(`${props.updateUrl}/${id}`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': props.csrf,
            },
            credentials: 'same-origin',
            body: JSON.stringify({
                _method: 'PUT',
                schedule_from: formatDateTime(start).slice(0, 16),
                schedule_to: formatDateTime(end).slice(0, 16),
            }),
        });

        if (response.ok) {
            window.emitter?.emit('add-flash', { type: 'success', message: props.labels.updated || 'Updated' });
        }
    } catch (error) {
        // keep the previous grid on failure
    } finally {
        isUpdating = false;

        if (lastViewRange) {
            getActivities(lastViewRange);
        }
    }
}

let themeObserver = null;

onMounted(() => {
    themeObserver = new MutationObserver(() => {
        theme.value = document.documentElement.classList.contains('dark') ? 'dark' : 'light';
    });
    themeObserver.observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });
    window.emitter?.on('change-theme', (next) => { theme.value = next === 'dark' ? 'dark' : 'light'; });
});

onBeforeUnmount(() => {
    themeObserver?.disconnect();
    cellObserver?.disconnect();
    if (ariaFrame) {
        cancelAnimationFrame(ariaFrame);
    }
    window.removeEventListener('mousemove', onResizeMove);
    window.removeEventListener('mouseup', onResizeEnd);
});
</script>

<template>
    <section class="t-calendar" :dir="dir" :lang="locale" :aria-label="labels.label || 'Calendar'">
        <header class="t-calendar__toolbar">
            <div class="t-calendar__nav">
                <button type="button" class="t-icon-btn t-icon-btn--sm" :aria-label="labels.previous || 'Previous'" :title="labels.previous || 'Previous'" @click="previous">
                    <UiIcon name="chevron-left" :size="16" :stroke-width="2" directional />
                </button>

                <UiButton variant="secondary" size="sm" @click="today">{{ labels.today || 'Today' }}</UiButton>

                <button type="button" class="t-icon-btn t-icon-btn--sm" :aria-label="labels.next || 'Next'" :title="labels.next || 'Next'" @click="next">
                    <UiIcon name="chevron-right" :size="16" :stroke-width="2" directional />
                </button>
            </div>

            <p class="t-calendar__range" aria-live="polite">
                <bdi>{{ rangeLabel }}</bdi>
                <UiSpinner v-if="loading" :label="labels.loading || 'Loading'" :size="14" />
            </p>

            <div class="t-calendar__views" role="group" :aria-label="labels.views || 'Views'">
                <button
                    v-for="view in VIEWS"
                    :key="view.id"
                    type="button"
                    class="t-calendar__view"
                    :class="{ 't-calendar__view--active': activeView === view.id }"
                    :aria-pressed="activeView === view.id ? 'true' : 'false'"
                    @click="setView(view.id)"
                >
                    {{ view.label }}
                </button>
            </div>
        </header>

        <div ref="bodyRef" class="t-calendar__body">
            <VueCal
                ref="calendar"
                :class="{ 'vuecal--dark': theme === 'dark' }"
                hide-view-selector
                :watch-real-time="true"
                :twelve-hour="false"
                :disable-views="['years', 'year']"
                :active-view="activeView"
                :events="events"
                :editable-events="false"
                time-format="H:mm"
                events-on-month-view="stack"
                :overlaps-per-time-step="false"
                :cell-click-hold="false"
                sticky-events
                :events-overlap="true"
                :detailed-time="true"
                :locale="locale"
                @ready="onViewChange"
                @view-change="onViewChange"
                @event-click="goToActivity"
            >
                <template #no-event>
                    {{ labels.empty || 'No events' }}
                </template>

                <template #event="{ event }">
                    <div class="event-resize-handle event-resize-handle--top" :title="labels.dragStart || 'Drag to change start time'" @mousedown.stop.prevent="beginResize($event, event, 'start')">
                        <span class="event-resize-handle__grip"></span>
                    </div>

                    <div class="vuecal__event-content" :style="{ '--si-event-bg': event._bgColor || '#0E90D9' }" draggable="false" @dragstart.prevent>
                        <div v-if="! event._isShort" class="vuecal__event-title">
                            {{ event.title }}
                        </div>

                        <div v-if="! event._isShort" class="vuecal__event-time">                            <bdi dir="ltr" class="vuecal__event-time-range">{{ formatTime(event.start) }} – {{ formatTime(event.end) }}</bdi>
                        </div>
                    </div>

                    <div v-if="event._isShort" class="vuecal__event-label" :style="{ '--si-event-bg': event._bgColor || '#0E90D9' }">
                        <div class="vuecal__event-title">{{ event.title }}</div>
                        <div class="vuecal__event-time"><bdi dir="ltr">{{ formatTime(event.start) }} – {{ formatTime(event.end) }}</bdi></div>
                    </div>

                    <div class="event-resize-handle event-resize-handle--bottom" :title="labels.dragEnd || 'Drag to change end time'" @mousedown.stop.prevent="beginResize($event, event, 'end')">
                        <span class="event-resize-handle__grip"></span>
                    </div>
                </template>
            </VueCal>
        </div>

        <div v-if="dragPreview.visible" class="t-calendar__drag-preview" :style="{ left: `${dragPreview.x}px`, top: `${dragPreview.y}px` }">
            <div class="t-calendar__drag-title">{{ dragPreview.title }}</div>
            <div class="t-calendar__drag-line">{{ dragPreview.currentLabel }}</div>
            <div v-if="dragPreview.targetLabel" class="t-calendar__drag-line">{{ dragPreview.targetLabel }}</div>
            <div v-if="dragPreview.actionLabel" class="t-calendar__drag-hint">{{ dragPreview.actionLabel }}</div>
        </div>
    </section>
</template>
