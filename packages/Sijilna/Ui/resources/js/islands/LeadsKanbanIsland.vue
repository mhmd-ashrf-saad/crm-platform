<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, reactive, ref } from 'vue';
import RecordBoard from '../components/RecordBoard.vue';
import UiGlyph from '../components/UiGlyph.vue';
import UiTextInput from '../components/UiTextInput.vue';
import UiTextarea from '../components/UiTextarea.vue';
import UiDatePicker from '../components/UiDatePicker.vue';
import UiFormLayout from '../components/UiFormLayout.vue';

const props = defineProps({
    getUrl: { type: String, required: true },
    viewUrlTemplate: { type: String, required: true },
    createUrl: { type: String, default: '' },
    stageUpdateUrlTemplate: { type: String, required: true },
    lookupUrl: { type: String, required: true },
    indexUrl: { type: String, required: true },
    pipelineId: { type: [String, Number], required: true },
    pipelines: { type: Array, default: () => [] },
    columns: { type: Array, default: () => [] },
    labels: { type: Object, default: () => ({}) },
    permissions: { type: Object, default: () => ({}) },
});

const emit = defineEmits(['noop']);

const stages = ref([]);
const isLoading = ref(true);
const isLoadingMoreStage = ref(null);
const pendingStageId = ref(null);
const dragging = ref(null);
const draggingId = ref(null);
const applied = reactive({ columns: [] });
const searchText = ref('');
const showFilters = ref(false);
const showCardSettings = ref(false);
const showPipelines = ref(false);
const lookupState = reactive({ column: null, query: '', results: [], loading: false });
const lookupSeq = ref(0);

const cardFields = reactive({
    contactPerson: true,
    rottenDays: true,
    assignedUser: true,
    leadValue: true,
    source: true,
    type: true,
    tags: true,
});

const dialog = ref(null);
const dialogForm = reactive({ lead_value: '', lost_reason: '', closed_at: '' });
const dialogSaving = ref(false);
const dialogError = ref('');
const dialogPanel = ref(null);
const filterTrigger = ref(null);
const cardSettingsTrigger = ref(null);
const pipelineTrigger = ref(null);
let dialogTrigger = null;

const cardFieldKeys = [
    'contactPerson',
    'rottenDays',
    'assignedUser',
    'leadValue',
    'source',
    'type',
    'tags',
];

const activeFilterChips = computed(() => {
    const chips = [];

    applied.columns.forEach((column, columnIndex) => {
        const meta = props.columns.find((item) => item.index === column.index);

        if (!meta) {
            return;
        }

        if (column.index === 'all') {
            return;
        }

        if (meta.type === 'date' || meta.type === 'datetime') {
            const label = typeof column.value === 'string'
                ? (meta.filterable_options.find((option) => option.name === column.value)?.label || column.value)
                : (Array.isArray(column.value?.[0]) ? column.value[0].join(' - ') : String(column.value));

            chips.push({ columnIndex, valueIndex: null, label: `${meta.label}: ${label}` });

            return;
        }

        const values = Array.isArray(column.value) ? column.value : [column.value];

        values.forEach((value, valueIndex) => {
            const text = typeof value === 'object'
                ? (value?.label || value?.name || value?.value || '')
                : (meta.filterable_options?.find((option) => String(option.value) === String(value))?.label || value);

            chips.push({ columnIndex, valueIndex, label: `${meta.label}: ${text}` });
        });
    });

    return chips;
});

const filterColumns = computed(() => props.columns.filter((column) => column.filterable));

onMounted(() => {
    try {
        const stored = JSON.parse(window.localStorage.getItem('lead_kanban_card_fields') || 'null');

        if (stored && typeof stored === 'object') {
            cardFieldKeys.forEach((key) => {
                if (key in stored) {
                    cardFields[key] = Boolean(stored[key]);
                }
            });
        }
    } catch (error) {
        // ignore corrupt local storage
    }

    boot();
    document.addEventListener('keydown', onGlobalKeydown);
});

onBeforeUnmount(() => {
    document.removeEventListener('keydown', onGlobalKeydown);
});

function onGlobalKeydown(event) {
    if (event.key !== 'Escape' || event.defaultPrevented) {
        return;
    }

    if (dialog.value) {
        closeDialog(true);
    } else if (showFilters.value || showCardSettings.value || showPipelines.value) {
        closePopovers(true);
    }
}

function closePopovers(returnFocus = false) {
    const wasFilters = showFilters.value;
    const wasCardSettings = showCardSettings.value;
    const wasPipelines = showPipelines.value;

    showFilters.value = false;
    showCardSettings.value = false;
    showPipelines.value = false;

    if (! returnFocus) {
        return;
    }

    nextTick(() => {
        if (wasFilters) {
            filterTrigger.value?.focus();
        } else if (wasCardSettings) {
            cardSettingsTrigger.value?.focus();
        } else if (wasPipelines) {
            pipelineTrigger.value?.focus();
        }
    });
}

function boot() {
    fetchStages();
}

function buildParams(extra = {}) {
    const params = {
        search: '',
        searchFields: '',
        pipeline_id: props.pipelineId,
        limit: 10,
        ...extra,
    };

    applied.columns.forEach((column) => {
        if (column.index === 'all') {
            if (!column.value?.length) {
                return;
            }

            params.search += `title:${column.value.join(',')};`;
            params.searchFields += 'title:like;';

            return;
        }

        if (column.type === 'date' || column.type === 'datetime') {
            if (column.value && column.value.length) {
                params[column.index] = column.value;
            }

            return;
        }

        const values = Array.isArray(column.value) ? column.value : [column.value];

        params.search += column.filterable_type === 'searchable_dropdown'
            ? `${column.index}:${values.map((option) => option?.value ?? option).join(',')};`
            : `${column.index}:${values.join(',')};`;

        params.searchFields += `${column.index}:${column.search_field};`;
    });

    return params;
}

function normalizeStages(data) {
    return Object.entries(data || {})
        .map(([sortOrder, stage]) => ({
            ...stage,
            sort_order: Number(sortOrder),
            count: stage.leads?.meta?.total ?? 0,
        }))
        .sort((a, b) => a.sort_order - b.sort_order);
}

function fetchStages(extra = {}) {
    return window.axios
        .get(props.getUrl, { params: buildParams(extra) })
        .then((response) => {
            stages.value = normalizeStages(response.data);
        })
        .catch((error) => {
            emitFlash('error', error.response?.data?.message || error.message);
        })
        .finally(() => {
            isLoading.value = false;
        });
}

function emitFlash(type, message) {
    if (window.emitter?.emit) {
        window.emitter.emit('add-flash', { type, message });
    }
}

function search() {
    applied.columns = applied.columns.filter((column) => column.index !== 'all');

    if (searchText.value.trim() !== '') {
        applied.columns.push({ index: 'all', value: [searchText.value.trim()] });
    }

    fetchStages();
}

function clearSearch() {
    searchText.value = '';
    search();
}

function findApplied(columnIndex) {
    return applied.columns.find((column) => column.index === columnIndex);
}

function isOptionApplied(column, value) {
    const current = findApplied(column.index);

    if (!current) {
        return false;
    }

    const values = Array.isArray(current.value) ? current.value : [current.value];

    if (column.filterable_type === 'searchable_dropdown') {
        return values.some((item) => String(item?.value ?? item) === String(value));
    }

    return values.map(String).includes(String(value));
}

function toggleOption(column, value) {
    let current = findApplied(column.index);

    if (!current) {
        current = { ...column, value: column.allow_multiple_values ? [] : '' };
        applied.columns.push(current);
    }

    if (column.type === 'date' || column.type === 'datetime') {
        current.value = current.value === value ? [] : value;

        return;
    }

    if (column.allow_multiple_values) {
        if (column.filterable_type === 'searchable_dropdown') {
            const exists = current.value.findIndex((item) => String(item?.value ?? item) === String(value.value ?? value));

            if (exists >= 0) {
                current.value.splice(exists, 1);
            } else {
                current.value.push(value);
            }
        } else if (isOptionApplied(column, value)) {
            current.value = current.value.filter((item) => String(item) !== String(value));
        } else {
            current.value.push(String(value));
        }
    } else {
        current.value = String(value);
    }
}

function setCustomRange(column, bound, value) {
    let current = findApplied(column.index);

    if (!current) {
        current = { ...column, value: [['', '']] };
        applied.columns.push(current);
    }

    if (!Array.isArray(current.value?.[0])) {
        current.value = [['', '']];
    }

    current.value[0][bound === 'from' ? 0 : 1] = value;
}

function customRangeValue(column, bound) {
    const current = findApplied(column.index);

    if (!current || !Array.isArray(current.value?.[0])) {
        return '';
    }

    return current.value[0][bound === 'from' ? 0 : 1] || '';
}

function clearColumn(columnIndex) {
    applied.columns = applied.columns.filter((column) => column.index !== columnIndex);

    if (columnIndex === 'all') {
        searchText.value = '';
    }
}

function removeChip(chip) {
    const column = applied.columns[chip.columnIndex];

    if (!column) {
        return;
    }

    if ((column.type === 'date' || column.type === 'datetime') || chip.valueIndex === null) {
        clearColumn(column.index);

        return;
    }

    column.value.splice(chip.valueIndex, 1);

    if (!column.value.length) {
        clearColumn(column.index);
    }
}

function clearAllFilters() {
    applied.columns = [];

    if (searchText.value === '') {
        return;
    }

    searchText.value = '';
}

function applyFilters() {
    showFilters.value = false;
    fetchStages();
}

function lookupSearch(column, query) {
    lookupState.column = column.index;
    lookupState.query = query;
    lookupState.results = [];
    lookupState.loading = false;

    if (query.trim().length < 2) {
        return;
    }

    const current = ++lookupSeq.value;

    lookupState.loading = true;

    window.axios
        .get(props.lookupUrl, { params: { column: column.index, search: query.trim() } })
        .then((response) => {
            if (current === lookupSeq.value) {
                lookupState.results = response.data?.data ?? response.data ?? [];
            }
        })
        .catch(() => {
            if (current === lookupSeq.value) {
                lookupState.results = [];
            }
        })
        .finally(() => {
            if (current === lookupSeq.value) {
                lookupState.loading = false;
            }
        });
}

function toggleCardField(key) {
    cardFields[key] = !cardFields[key];

    try {
        window.localStorage.setItem('lead_kanban_card_fields', JSON.stringify({ ...cardFields }));
    } catch (error) {
        // storage might be unavailable
    }
}

function onDragStart({ event, lead, stage }) {
    dragging.value = { lead, stage };
    draggingId.value = lead.id;

    if (event.dataTransfer) {
        event.dataTransfer.effectAllowed = 'move';
        event.dataTransfer.setData('text/plain', String(lead.id));
    }
}

function onDragEnd() {
    dragging.value = null;
    draggingId.value = null;
}

function onDrop(targetStage) {
    const dragged = dragging.value;

    dragging.value = null;
    draggingId.value = null;

    if (!dragged || dragged.stage.id === targetStage.id) {
        return;
    }

    attemptMove(dragged.lead, targetStage);
}

function onMoveLead({ lead, stage, direction }) {
    const index = stages.value.findIndex((item) => item.id === stage.id);
    const target = stages.value[index + direction];

    if (!target) {
        return;
    }

    attemptMove(lead, target);
}

function attemptMove(lead, targetStage) {
    if (['won', 'lost'].includes(targetStage.code)) {
        openDialog(lead, targetStage);

        return;
    }

    pendingStageId.value = targetStage.id;

    window.axios
        .put(props.stageUpdateUrlTemplate.replace('__LEAD_ID__', String(lead.id)), {
            lead_pipeline_stage_id: targetStage.id,
        })
        .then((response) => {
            emitFlash('success', response.data.message);
        })
        .catch((error) => {
            emitFlash('error', error.response?.data?.message || error.message);
        })
        .finally(() => {
            pendingStageId.value = null;
            fetchStages();
        });
}

function openDialog(lead, stage) {
    dialogTrigger = document.activeElement instanceof HTMLElement ? document.activeElement : null;
    dialog.value = { lead, stage };
    dialogForm.lead_value = lead.lead_value ?? '';
    dialogForm.lost_reason = '';
    dialogForm.closed_at = '';
    dialogError.value = '';

    nextTick(() => {
        dialogPanel.value?.querySelector('input, textarea, button')?.focus();
    });
}

function closeDialog(returnFocus = false) {
    if (dialogSaving.value || ! dialog.value) {
        return;
    }

    dialog.value = null;

    if (! returnFocus) {
        dialogTrigger = null;

        return;
    }

    const target = dialogTrigger;

    dialogTrigger = null;

    nextTick(() => {
        if (target && target.isConnected) {
            target.focus();
        }
    });
}

function submitDialog() {
    if (!dialog.value || dialogSaving.value) {
        return;
    }

    const { lead, stage } = dialog.value;
    const payload = { lead_pipeline_stage_id: stage.id };

    if (stage.code === 'won') {
        payload.lead_value = dialogForm.lead_value;
        payload.closed_at = dialogForm.closed_at;
    } else {
        payload.lost_reason = dialogForm.lost_reason;
        payload.closed_at = dialogForm.closed_at;
    }

    dialogSaving.value = true;
    dialogError.value = '';

    window.axios
        .put(props.stageUpdateUrlTemplate.replace('__LEAD_ID__', String(lead.id)), payload)
        .then((response) => {
            emitFlash('success', response.data.message);
            dialog.value = null;
            dialogTrigger = null;
        })
        .catch((error) => {
            dialogError.value = error.response?.data?.message || error.message;
        })
        .finally(() => {
            dialogSaving.value = false;
            fetchStages();
        });
}

function onDialogKeydown(event) {
    if (event.key === 'Escape') {
        event.preventDefault();
        closeDialog(true);

        return;
    }

    if (event.key !== 'Tab' || !dialogPanel.value) {
        return;
    }

    const items = Array.from(
        dialogPanel.value.querySelectorAll('button, [href], input, select, textarea, [tabindex]:not([tabindex="-1"])')
    ).filter((el) => !el.disabled && el.offsetParent !== null);

    if (!items.length) {
        return;
    }

    const first = items[0];
    const last = items[items.length - 1];

    if (event.shiftKey && document.activeElement === first) {
        event.preventDefault();
        last.focus();
    } else if (!event.shiftKey && document.activeElement === last) {
        event.preventDefault();
        first.focus();
    }
}

function onScroll({ stage, event }) {
    const el = event.target;
    const atBottom = el.scrollHeight - el.scrollTop - el.clientHeight <= 5;

    if (!atBottom || isLoadingMoreStage.value !== null) {
        return;
    }

    const meta = stage.leads?.meta;

    if (!meta || meta.current_page >= meta.last_page) {
        return;
    }

    isLoadingMoreStage.value = stage.id;

    window.axios
        .get(props.getUrl, {
            params: buildParams({
                pipeline_stage_id: stage.id,
                pipeline_id: props.pipelineId,
                page: meta.current_page + 1,
                limit: 10,
            }),
        })
        .then((response) => {
            const fresh = normalizeStages(response.data);
            const current = stages.value.find((item) => item.id === stage.id);
            const incoming = fresh[0];

            if (current && incoming) {
                current.leads.data = current.leads.data.concat(incoming.leads.data);
                current.leads.meta = incoming.leads.meta;
                current.count = incoming.leads.meta.total;
            }
        })
        .catch((error) => {
            emitFlash('error', error.response?.data?.message || error.message);
        })
        .finally(() => {
            isLoadingMoreStage.value = null;
        });
}

function viewUrlFor() {
    return `${props.indexUrl}?pipeline_id=${props.pipelineId}`;
}

function tableUrl() {
    return `${props.indexUrl}?view_type=table&pipeline_id=${props.pipelineId}`;
}

function pipelineUrl(id) {
    return `${props.indexUrl}?pipeline_id=${id}`;
}
</script>

<template>
    <div class="t-board">
        <div class="t-board-toolbar toolbar">
            <div class="t-board-toolbar__left toolbarLeft">
                <div class="t-search-box">
                    <span class="t-search-box__icon"><UiGlyph name="search" :size="16" /></span>
                    <input
                        v-model="searchText"
                        type="text"
                        class="t-input"
                        data-testid="board.toolbar.search"
                        :placeholder="labels.searchPlaceholder"
                        :aria-label="labels.searchPlaceholder"
                        autocomplete="off"
                        @keyup.enter="search"
                    />
                    <button
                        v-if="searchText"
                        type="button"
                        class="t-search-box__clear"
                        :aria-label="labels.clearSearch"
                        :title="labels.clearSearch"
                        @click="clearSearch"
                    >
                        <UiGlyph name="close" :size="14" />
                    </button>
                </div>

                <div class="t-board-popover-anchor">
                    <button
                        ref="filterTrigger"
                        type="button"
                        class="t-btn t-btn--secondary t-btn--sm t-datagrid__filter-btn"
                        data-testid="board.toolbar.filter"
                        :class="{ 't-datagrid__filter-btn--active': activeFilterChips.length > 0 }"
                        :aria-label="labels.filter"
                        :title="labels.filter"
                        :aria-expanded="showFilters ? 'true' : 'false'"
                        aria-haspopup="dialog"
                        aria-controls="kanban-filters-popover"
                        @click="showFilters = !showFilters; showCardSettings = false; showPipelines = false"
                    >
                        <UiGlyph name="filter" :size="14" :stroke-width="2" />
                        <span class="sr-only">{{ labels.filter }}</span>
                        <span v-if="activeFilterChips.length" class="t-datagrid__filter-count">{{ activeFilterChips.length }}</span>
                    </button>

                    <div v-if="showFilters" id="kanban-filters-popover" class="t-board-popover t-board-popover--start" role="dialog" :aria-label="labels.filters" @click.stop>
                        <h3 class="t-toolbar-popover__title">{{ labels.filters }}</h3>

                        <div v-for="column in filterColumns" :key="column.index" class="t-toolbar-popover__group">
                            <div class="t-toolbar-popover__label">
                                <span>{{ column.label }}</span>
                                <button
                                    v-if="findApplied(column.index)"
                                    type="button"
                                    class="t-toolbar-popover__link"
                                    @click="clearColumn(column.index)"
                                >
                                    {{ labels.clearAll }}
                                </button>
                            </div>

                            <template v-if="column.type === 'date' || column.type === 'datetime'">
                                <div class="t-toolbar-popover__options">
                                    <button
                                        v-for="option in column.filterable_options || []"
                                        :key="option.name || option.value"
                                        type="button"
                                        class="t-filter-option"
                                        :aria-pressed="findApplied(column.index)?.value === (option.name || option.value) ? 'true' : 'false'"
                                        @click="toggleOption(column, option.name || option.value)"
                                    >
                                        {{ option.label }}
                                    </button>
                                </div>

                                <div class="t-filter-range">
                                    <UiDatePicker
                                        :model-value="customRangeValue(column, 'from')"
                                        mode="date"
                                        @update:model-value="setCustomRange(column, 'from', $event)"
                                    />
                                    <span>{{ labels.to }}</span>
                                    <UiDatePicker
                                        :model-value="customRangeValue(column, 'to')"
                                        mode="date"
                                        @update:model-value="setCustomRange(column, 'to', $event)"
                                    />
                                </div>
                            </template>

                            <template v-else-if="column.filterable_type === 'searchable_dropdown'">
                                <div class="t-filter-range">
                                    <input
                                        type="text"
                                        class="t-input"
                                        :placeholder="labels.searchSelect"
                                        :aria-label="column.label"
                                        @input="lookupSearch(column, $event.target.value)"
                                    />
                                </div>

                                <div v-if="lookupState.column === column.index" class="t-toolbar-popover__options">
                                    <button
                                        v-for="option in lookupState.results"
                                        :key="option.value"
                                        type="button"
                                        class="t-filter-option"
                                        :aria-pressed="isOptionApplied(column, option.value) ? 'true' : 'false'"
                                        @click="toggleOption(column, { label: option.label, value: option.value })"
                                    >
                                        {{ option.label }}
                                    </button>
                                    <span v-if="!lookupState.loading && !lookupState.results.length && lookupState.query.length > 1" class="t-toolbar-popover__label">
                                        {{ labels.noResults }}
                                    </span>
                                </div>

                            </template>

                            <template v-else-if="column.filterable_type === 'dropdown'">
                                <div class="t-toolbar-popover__options">
                                    <button
                                        v-for="option in column.filterable_options || []"
                                        :key="option.value"
                                        type="button"
                                        class="t-filter-option"
                                        :aria-pressed="isOptionApplied(column, option.value) ? 'true' : 'false'"
                                        @click="toggleOption(column, option.value)"
                                    >
                                        {{ option.label }}
                                    </button>
                                </div>
                            </template>

                            <template v-else>
                                <input
                                    type="text"
                                    class="t-input"
                                    :placeholder="labels.select"
                                    :aria-label="column.label"
                                    @keyup.enter="toggleOption(column, $event.target.value); $event.target.value = ''"
                                />
                            </template>
                        </div>

                        <div v-if="activeFilterChips.length" class="t-toolbar-popover__options">
                            <span v-for="(chip, index) in activeFilterChips" :key="index" class="t-filter-chip">
                                {{ chip.label }}
                                <button type="button" class="t-filter-chip__remove" :aria-label="labels.removeFilter" @click="removeChip(chip)">
                                    <UiGlyph name="close" :size="12" />
                                </button>
                            </span>
                        </div>

                        <div class="t-record-show__actions">
                            <button type="button" class="t-btn t-btn--primary t-btn--sm" @click="applyFilters">
                                {{ labels.applyFilters }}
                            </button>
                            <button type="button" class="t-btn t-btn--tertiary t-btn--sm" @click="clearAllFilters">
                                {{ labels.clearAll }}
                            </button>
                        </div>
                    </div>
                </div>

                <div class="t-board-popover-anchor">
                    <button
                        ref="cardSettingsTrigger"
                        type="button"
                        class="t-toolbar-button toolbar icon-setting"
                        data-testid="board.toolbar.columns"
                        :aria-label="labels.cardSettings"
                        :title="labels.cardSettings"
                        :aria-expanded="showCardSettings ? 'true' : 'false'"
                        aria-haspopup="dialog"
                        aria-controls="kanban-card-settings-popover"
                        @click="showCardSettings = !showCardSettings; showFilters = false; showPipelines = false"
                    >
                        <UiGlyph name="sliders" :size="16" />
                    </button>

                    <div v-if="showCardSettings" id="kanban-card-settings-popover" class="t-board-popover t-board-popover--start" role="dialog" :aria-label="labels.cardSettings">
                        <h3 class="t-toolbar-popover__title">{{ labels.cardSettings }}</h3>

                        <label v-for="key in cardFieldKeys" :key="key" class="t-check-option">
                            <input
                                type="checkbox"
                                class="t-checkbox"
                                :checked="cardFields[key]"
                                @change="toggleCardField(key)"
                            />
                            <span>{{ labels.cardFieldLabels[key] }}</span>
                        </label>
                    </div>
                </div>
            </div>

            <div class="t-board-toolbar__right">
                <div class="t-board-popover-anchor">
                    <button
                        ref="pipelineTrigger"
                        type="button"
                        class="t-pipeline-select"
                        data-testid="board.pipeline-trigger"
                        aria-haspopup="menu"
                        aria-controls="kanban-pipeline-menu"
                        :aria-expanded="showPipelines ? 'true' : 'false'"
                        @click="showPipelines = !showPipelines; showFilters = false; showCardSettings = false"
                    >
                        <span>{{ labels.currentPipeline }}</span>
                        <UiGlyph name="chevron-down" :size="14" />
                    </button>

                    <div v-if="showPipelines" id="kanban-pipeline-menu" class="t-board-popover t-pipeline-menu" role="menu">
                        <span class="t-toolbar-popover__label">{{ labels.allPipelines }}</span>
                        <a
                            v-for="pipeline in pipelines"
                            :key="pipeline.id"
                            :href="pipelineUrl(pipeline.id)"
                            class="t-pipeline-menu__item"
                            :class="{ 't-pipeline-menu__item--active': String(pipeline.id) === String(pipelineId) }"
                            role="menuitem"
                        >
                            {{ pipeline.name }}
                        </a>
                    </div>
                </div>

                <div class="t-segmented t-view-switcher" role="group" :aria-label="labels.viewSwitcher">
                    <a
                        data-testid="board.view.kanban"
                        :href="viewUrlFor()"
                        class="t-segmented__item t-segmented__item--active"
                        :aria-current="'page'"
                        :aria-label="labels.kanbanView"
                        :title="labels.kanbanView"
                    >
                        <UiGlyph name="dashboard" :size="16" />
                    </a>
                    <a
                        data-testid="board.view.table"
                        :href="tableUrl()"
                        class="t-segmented__item"
                        :aria-label="labels.tableView"
                        :title="labels.tableView"
                    >
                        <UiGlyph name="note" :size="16" />
                    </a>
                </div>
            </div>
        </div>

        <div v-if="isLoading" class="t-record-board" aria-busy="true">
            <div v-for="column in 4" :key="column" class="t-record-board__column">
                <div class="t-record-board__header">
                    <div class="t-skeleton" style="width: 60%; height: 16px"></div>
                    <div class="t-skeleton" style="width: 40%; height: 12px"></div>
                </div>
                <div class="t-record-board__cards">
                    <div v-for="card in 3" :key="card" class="t-record-board__card-wrap">
                        <div class="t-skeleton" style="width: 100%; height: 96px"></div>
                    </div>
                </div>
            </div>
        </div>

        <template v-else>
            <RecordBoard
                :stages="stages"
                :fields="cardFields"
                :labels="labels.board"
                :view-url-template="viewUrlTemplate"
                :create-url="createUrl"
                :permissions="permissions"
                :dragging-id="draggingId"
                :pending-stage-id="pendingStageId"
                :loading-more-stage-id="isLoadingMoreStage"
                @dragstart="onDragStart"
                @dragend="onDragEnd"
                @drop="onDrop"
                @move-lead="onMoveLead"
                @load-more="onScroll"
            />
        </template>

        <Teleport to="body">
            <div
                v-if="dialog"
                class="t-dialog-backdrop"
                role="presentation"
                @click.self="closeDialog()"
                @keydown="onDialogKeydown"
            >
                <div
                    ref="dialogPanel"
                    class="t-dialog"
                    role="dialog"
                    aria-modal="true"
                    :aria-label="labels.stageDialog.title"
                >
                    <div class="t-dialog__header">
                        <h3 class="t-dialog__title">{{ labels.stageDialog.title }}</h3>
                        <button
                            type="button"
                            class="t-icon-btn t-icon-btn--sm"
                            :aria-label="labels.stageDialog.cancel"
                            :title="labels.stageDialog.cancel"
                            @click="closeDialog()"
                        >
                            <UiGlyph name="close" :size="16" />
                        </button>
                    </div>

                    <form class="t-dialog__body" @submit.prevent="submitDialog">
                        <p class="t-form-section__description">
                            {{ dialog.lead.title }} — {{ dialog.stage.name }}
                        </p>

                        <UiFormLayout
                            v-if="dialog.stage.code === 'won'"
                            :label="labels.stageDialog.wonValue"
                            required
                        >
                            <UiTextInput v-model="dialogForm.lead_value" type="text" inputmode="decimal" />
                        </UiFormLayout>

                        <UiFormLayout v-else :label="labels.stageDialog.lostReason">
                            <UiTextarea v-model="dialogForm.lost_reason" :rows="3" />
                        </UiFormLayout>

                        <UiFormLayout :label="labels.stageDialog.closedAt">
                            <UiDatePicker v-model="dialogForm.closed_at" mode="datetime" />
                        </UiFormLayout>

                        <p v-if="dialogError" class="t-form-field__error" role="alert">{{ dialogError }}</p>

                        <div class="t-dialog__footer" style="margin-inline: calc(var(--t-spacing-4) * -1); margin-block-end: calc(var(--t-spacing-4) * -1)">
                            <button type="button" class="t-btn t-btn--tertiary" @click="closeDialog()">
                                {{ labels.stageDialog.cancel }}
                            </button>
                            <button type="submit" class="t-btn t-btn--primary" :disabled="dialogSaving">
                                {{ labels.stageDialog.save }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </Teleport>
    </div>
</template>
