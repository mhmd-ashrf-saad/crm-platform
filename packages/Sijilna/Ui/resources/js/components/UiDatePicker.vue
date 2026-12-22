<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import UiField from './UiField.vue';
import UiIcon from './UiIcon.vue';

const props = defineProps({
    id: { type: String, default: '' },
    name: { type: String, required: true },
    label: { type: String, default: '' },
    modelValue: { type: String, default: '' },
    placeholder: { type: String, default: 'YYYY-MM-DD' },
    required: { type: Boolean, default: false },
    error: { type: String, default: '' },
    hint: { type: String, default: '' },
    hideLabel: { type: Boolean, default: false },
    labels: { type: Object, default: () => ({}) },
    mode: { type: String, default: 'date' },
    invalid: { type: Boolean, default: false },
    disabled: { type: Boolean, default: false },
    testid: { type: String, default: '' },
});

const emit = defineEmits(['update:modelValue']);

const hasField = computed(() => Boolean(props.name || props.label || props.error || props.hint));
const isInvalid = computed(() => Boolean(props.error) || props.invalid);
const isNative = computed(() => props.mode === 'datetime' || ! hasField.value);

const inputValue = computed(() => {
    if (! props.modelValue) {
        return '';
    }

    if (props.mode === 'datetime') {
        return String(props.modelValue).replace(' ', 'T').slice(0, 16);
    }

    return String(props.modelValue).slice(0, 10);
});

function onNativeChange(event) {
    const raw = event.target.value;

    if (! raw) {
        emit('update:modelValue', '');

        return;
    }

    if (props.mode === 'datetime') {
        emit('update:modelValue', raw.replace('T', ' ').slice(0, 16) + ':00');

        return;
    }

    emit('update:modelValue', raw);
}

const open = ref(false);
const root = ref(null);
const input = ref(null);
const panel = ref(null);
const viewYear = ref(new Date().getFullYear());
const viewMonth = ref(new Date().getMonth());
const activeYmd = ref('');

function pad(value) {
    return String(value).padStart(2, '0');
}

function ymdOf(year, month, day) {
    return year + '-' + pad(month + 1) + '-' + pad(day);
}

function parseYmd(value) {
    const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(String(value || '').trim());

    if (! match) {
        return null;
    }

    const year = Number(match[1]);
    const month = Number(match[2]) - 1;
    const day = Number(match[3]);
    const date = new Date(year, month, day);

    if (date.getFullYear() !== year || date.getMonth() !== month || date.getDate() !== day) {
        return null;
    }

    return { year, month, day };
}

function todayParts() {
    const now = new Date();

    return { year: now.getFullYear(), month: now.getMonth(), day: now.getDate() };
}

function localeTag() {
    const lang = (typeof document !== 'undefined' && document.documentElement.lang) || 'en';

    return lang + '-u-nu-latn';
}

const todayYmd = computed(() => {
    const parts = todayParts();

    return ymdOf(parts.year, parts.month, parts.day);
});

const selectedYmd = computed(() => {
    const parsed = parseYmd(props.modelValue);

    return parsed ? ymdOf(parsed.year, parsed.month, parsed.day) : '';
});

const monthLabel = computed(() => new Intl.DateTimeFormat(localeTag(), { month: 'long', year: 'numeric' })
    .format(new Date(viewYear.value, viewMonth.value, 1)));

const weekdayLabels = computed(() => {
    const formatter = new Intl.DateTimeFormat(localeTag(), { weekday: 'short' });

    return Array.from({ length: 7 }, (_, index) => formatter.format(new Date(2024, 0, 7 + index)));
});

const weeks = computed(() => {
    const firstDay = new Date(viewYear.value, viewMonth.value, 1).getDay();
    const daysInMonth = new Date(viewYear.value, viewMonth.value + 1, 0).getDate();
    const cells = [];

    for (let index = 0; index < firstDay; index++) {
        cells.push({ empty: true });
    }

    for (let day = 1; day <= daysInMonth; day++) {
        cells.push({
            empty: false,
            day,
            ymd: ymdOf(viewYear.value, viewMonth.value, day),
        });
    }

    while (cells.length % 7 !== 0) {
        cells.push({ empty: true });
    }

    const rows = [];

    for (let index = 0; index < cells.length; index += 7) {
        rows.push(cells.slice(index, index + 7));
    }

    return rows;
});

function dayLabel(cell) {
    const parts = parseYmd(cell.ymd);

    return new Intl.DateTimeFormat(localeTag(), { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' })
        .format(new Date(parts.year, parts.month, parts.day));
}

function syncViewFromActive() {
    const parsed = parseYmd(activeYmd.value);

    if (parsed) {
        viewYear.value = parsed.year;
        viewMonth.value = parsed.month;
    }
}

function openPanel() {
    if (open.value) {
        return;
    }

    const start = parseYmd(selectedYmd.value) || todayParts();

    activeYmd.value = ymdOf(start.year, start.month, start.day);
    viewYear.value = start.year;
    viewMonth.value = start.month;
    open.value = true;

    nextTick(() => {
        const active = panel.value && panel.value.querySelector('.t-datepicker__day[tabindex="0"]');

        (active || panel.value)?.focus();
    });
}

function closePanel(focusInput = true) {
    open.value = false;

    if (focusInput) {
        nextTick(() => input.value?.focus());
    }
}

function toggle() {
    if (open.value) {
        closePanel();
    } else {
        openPanel();
    }
}

function selectDay(ymd) {
    emit('update:modelValue', ymd);
    closePanel();
}

function moveActive(days) {
    const parsed = parseYmd(activeYmd.value) || todayParts();
    const date = new Date(parsed.year, parsed.month, parsed.day + days);

    activeYmd.value = ymdOf(date.getFullYear(), date.getMonth(), date.getDate());
    viewYear.value = date.getFullYear();
    viewMonth.value = date.getMonth();

    nextTick(() => panel.value?.querySelector('.t-datepicker__day[tabindex="0"]')?.focus());
}

function moveMonth(delta) {
    const parsed = parseYmd(activeYmd.value) || todayParts();
    const targetFirst = new Date(parsed.year, parsed.month + delta, 1);
    const daysInMonth = new Date(targetFirst.getFullYear(), targetFirst.getMonth() + 1, 0).getDate();
    const day = Math.min(parsed.day, daysInMonth);

    activeYmd.value = ymdOf(targetFirst.getFullYear(), targetFirst.getMonth(), day);
    viewYear.value = targetFirst.getFullYear();
    viewMonth.value = targetFirst.getMonth();

    nextTick(() => panel.value?.querySelector('.t-datepicker__day[tabindex="0"]')?.focus());
}

function onPanelKeydown(event) {
    const rtl = (document.documentElement.dir || '') === 'rtl';

    if (event.key === 'ArrowLeft' || event.key === 'ArrowRight') {
        event.preventDefault();

        const direction = (event.key === 'ArrowRight' ? 1 : -1) * (rtl ? -1 : 1);

        moveActive(direction);
    } else if (event.key === 'ArrowUp') {
        event.preventDefault();
        moveActive(-7);
    } else if (event.key === 'ArrowDown') {
        event.preventDefault();
        moveActive(7);
    } else if (event.key === 'PageUp') {
        event.preventDefault();
        moveMonth(-1);
    } else if (event.key === 'PageDown') {
        event.preventDefault();
        moveMonth(1);
    } else if (event.key === 'Escape') {
        event.preventDefault();
        event.stopPropagation();
        closePanel();
    }
}

function onDocumentClick(event) {
    if (open.value && root.value && ! root.value.contains(event.target)) {
        closePanel(false);
    }
}

function onInput(event) {
    emit('update:modelValue', event.target.value);
}

watch(open, (visible) => {
    if (visible) {
        document.addEventListener('mousedown', onDocumentClick, true);
    } else {
        document.removeEventListener('mousedown', onDocumentClick, true);
    }
});

onMounted(() => {
    if (open.value) {
        document.addEventListener('mousedown', onDocumentClick, true);
    }
});

onBeforeUnmount(() => document.removeEventListener('mousedown', onDocumentClick, true));
</script>

<template>
    <template v-if="! isNative">
        <UiField
                :id="id || name"
                :name="name"
                :label="label"
                :required="required"
                :error="error"
                :hint="hint"
                :hide-label="hideLabel"
            >
                <template #default="{ fieldId, describedBy, invalid }">
                    <div ref="root" class="t-datepicker">
                        <div class="t-datepicker__control">
                            <input
                                ref="input"
                                :id="fieldId || undefined"
                                :name="name"
                                :data-testid="testid || undefined"
                                type="text"
                                dir="ltr"
                                class="t-input t-datepicker__input"
                                :class="{ 't-input--error': isInvalid }"
                                :value="modelValue ?? ''"
                                :placeholder="placeholder"
                                :disabled="disabled"
                                :aria-describedby="describedBy"
                                :aria-invalid="isInvalid || undefined"
                                :aria-required="required || undefined"
                                autocomplete="off"
                                @input="onInput"
                            />

                            <button
                                type="button"
                                :data-testid="testid ? testid + '.toggle' : undefined"
                                class="t-icon-btn t-icon-btn--sm t-datepicker__toggle"
                                :aria-label="labels.openCalendar || 'Open calendar'"
                                aria-haspopup="dialog"
                                :aria-expanded="open ? 'true' : 'false'"
                                :disabled="disabled"
                                @click="toggle"
                            >
                                <UiIcon name="calendar" :size="16" />
                            </button>
                        </div>

                        <div
                            v-if="open"
                            ref="panel"
                            :data-testid="testid ? testid + '.panel' : undefined"
                            class="t-datepicker__panel"
                            role="dialog"
                            :aria-label="labels.chooseDate || label"
                            tabindex="-1"
                            @keydown="onPanelKeydown"
                        >
                            <div class="t-datepicker__head">
                                <button
                                    type="button"
                                    class="t-icon-btn t-icon-btn--sm"
                                    :aria-label="labels.previousMonth || 'Previous month'"
                                    @click="moveMonth(-1)"
                                >
                                    <UiIcon name="chevron-left" :size="16" directional />
                                </button>

                                <span class="t-datepicker__month" aria-live="polite">{{ monthLabel }}</span>

                                <button
                                    type="button"
                                    class="t-icon-btn t-icon-btn--sm"
                                    :aria-label="labels.nextMonth || 'Next month'"
                                    @click="moveMonth(1)"
                                >
                                    <UiIcon name="chevron-right" :size="16" directional />
                                </button>
                            </div>

                            <div class="t-datepicker__grid" role="grid" :aria-label="monthLabel">
                                <div class="t-datepicker__week" role="row">
                                    <span
                                        v-for="(weekday, index) in weekdayLabels"
                                        :key="index"
                                        class="t-datepicker__weekday"
                                        role="columnheader"
                                    >
                                        {{ weekday }}
                                    </span>
                                </div>

                                <div
                                    v-for="(week, weekIndex) in weeks"
                                    :key="weekIndex"
                                    class="t-datepicker__week"
                                    role="row"
                                >
                                    <template v-for="(cell, cellIndex) in week" :key="cellIndex">
                                        <span v-if="cell.empty" class="t-datepicker__blank" aria-hidden="true"></span>

                                        <button
                                            v-else
                                            type="button"
                                            role="gridcell"
                                            :data-testid="testid ? testid + '.day' : undefined"
                                            :data-date="cell.ymd"
                                            class="t-datepicker__day"
                                            :class="{
                                                't-datepicker__day--selected': cell.ymd === selectedYmd,
                                                't-datepicker__day--today': cell.ymd === todayYmd,
                                            }"
                                            :aria-selected="cell.ymd === selectedYmd ? 'true' : 'false'"
                                            :aria-label="dayLabel(cell)"
                                            :tabindex="cell.ymd === activeYmd ? 0 : -1"
                                            @click="selectDay(cell.ymd)"
                                            @focus="activeYmd = cell.ymd"
                                        >
                                            {{ cell.day }}
                                        </button>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </div>
                </template>
            </UiField>
    </template>

    <UiField
        v-else-if="hasField"
        :id="id || name"
        :name="name"
        :label="label"
        :required="required"
        :error="error"
        :hint="hint"
        :hide-label="hideLabel"
    >
        <template #default="{ fieldId, describedBy }">
            <input
                :id="fieldId || undefined"
                :name="name || undefined"
                :type="mode === 'datetime' ? 'datetime-local' : 'date'"
                :value="inputValue"
                :disabled="disabled"
                :placeholder="placeholder || undefined"
                :aria-describedby="describedBy"
                :aria-invalid="isInvalid || undefined"
                :aria-required="required || undefined"
                class="t-input"
                :class="{ 't-input--error': isInvalid }"
                @change="onNativeChange"
            />
        </template>
    </UiField>

    <input
        v-else
        :type="mode === 'datetime' ? 'datetime-local' : 'date'"
        :value="inputValue"
        :disabled="disabled"
        :placeholder="placeholder || undefined"
        :aria-invalid="isInvalid ? 'true' : null"
        class="t-input"
        :class="{ 't-input--error': isInvalid }"
        @change="onNativeChange"
    />
</template>
