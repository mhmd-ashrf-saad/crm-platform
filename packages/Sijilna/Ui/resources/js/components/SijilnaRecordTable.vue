<script setup>
import { computed, onBeforeUnmount, onMounted, reactive, ref } from 'vue';
import UiIcon from './UiIcon.vue';
import UiTag from './UiTag.vue';
import RecordTableRow from './RecordTableRow.vue';
import RecordTableHeaderCell from './RecordTableHeaderCell.vue';
import RecordTableCheckboxCell from './RecordTableCheckboxCell.vue';
import RecordTableEmptyState from './RecordTableEmptyState.vue';
import RecordTableToolbar from './RecordTableToolbar.vue';
import RecordTablePagination from './RecordTablePagination.vue';
import RecordTableFilterPanel from './RecordTableFilterPanel.vue';
import RecordTableColumnSettings from './RecordTableColumnSettings.vue';
import RecordTableMassActions from './RecordTableMassActions.vue';

const props = defineProps({
    src: { type: String, required: true },
    locale: { type: String, default: 'en' },
    dir: { type: String, default: 'ltr' },
    labels: { type: Object, default: () => ({}) },
    urls: { type: Object, default: () => ({}) },
    csrf: { type: String, default: '' },
    uid: { type: String, default: 'record-table' },
    defaultColumns: { type: Array, default: null },
});

const COLUMN_STORAGE_KEY = 'datagrid_column_visibility';
const STATE_STORAGE_KEY = 'datagrids';

const loading = ref(true);
const error = ref('');
const search = ref('');
const showFilters = ref(false);
const root = ref(null);

const available = reactive({
    id: null,
    columns: [],
    actions: [],
    massActions: [],
    records: [],
    meta: {},
});

const applied = reactive({
    pagination: { page: 1, perPage: 10 },
    sort: { column: null, order: null },
    filters: { columns: [{ index: 'all', value: [] }] },
    savedFilterId: null,
    massActions: { indices: [] },
});

const labels = computed(() => props.labels || {});

const visibleColumnsRaw = computed(() => available.columns.filter((column) => column.visibility !== false && column.visibility !== 0));

const hasActions = computed(() => available.actions.length > 0);
const actionsWidth = computed(() => hasActions.value ? `${Math.max(1, available.actions.length) * 32}px` : null);

const identityIndex = computed(() => {
    const visible = visibleColumnsRaw.value;

    if (! visible.length) {
        return '';
    }

    const preferred = ['title', 'name', 'subject', 'full_name', 'person_name'];
    const named = visible.find((column) => preferred.includes(column.index));

    if (named) {
        return named.index;
    }

    return visible[0].index;
});

const visibleColumns = computed(() => {
    const visible = visibleColumnsRaw.value;
    const identity = visible.find((column) => column.index === identityIndex.value);

    if (! identity) {
        return visible;
    }

    return [identity, ...visible.filter((column) => column !== identity)];
});

function minTokenFor(column) {
    if (column.index === identityIndex.value || ['title', 'name', 'subject', 'full_name'].includes(column.index)) {
        return '--sijilna-ui-col-min-name';
    }

    if (column.type === 'date' || column.type === 'datetime' || /(_at|date)$/i.test(column.index)) {
        return '--sijilna-ui-col-min-date';
    }

    if (/value|amount|price|total|revenue|cost|balance|budget/i.test(column.index)) {
        return '--sijilna-ui-col-min-money';
    }

    return '--sijilna-ui-col-min';
}

const gridTemplate = computed(() => {
    const tracks = visibleColumns.value.map((column) => `minmax(var(${minTokenFor(column)}), 1fr)`);

    return [
        'var(--t-table-checkbox-column-width)',
        ...tracks,
        ...(actionsWidth.value ? [actionsWidth.value] : []),
    ].join(' ');
});

const primaryId = (record) => record?.[available.meta.primary_column || 'id'];

const selected = computed(() => applied.massActions.indices);

const pageIds = computed(() => available.records.map(primaryId));

const allSelected = computed(() => pageIds.value.length > 0 && pageIds.value.every((id) => selected.value.includes(id)));

const someSelected = computed(() => pageIds.value.some((id) => selected.value.includes(id)) && ! allSelected.value);

const filterColumns = computed(() => (applied.filters.columns || []).filter((column) => column.index !== 'all'));

const filterCount = computed(() => filterColumns.value.filter((column) => hasValue(column)).length);

function clone(value) {
    return JSON.parse(JSON.stringify(value ?? null));
}

function hasValue(column) {
    if (! column) {
        return false;
    }

    if (Array.isArray(column.value)) {
        return column.value.some((entry) => (Array.isArray(entry) ? entry.some((part) => part !== '') : entry !== ''));
    }

    return column.value !== '' && column.value !== null && column.value !== undefined;
}

function chipText(column) {
    if (column.type === 'date' || column.type === 'datetime') {
        if (typeof column.value === 'string') {
            const source = available.columns.find((candidate) => candidate.index === column.index);
            const option = (source?.filterable_options || []).find((candidate) => candidate.name === column.value);

            return option?.label ?? column.value;
        }

        return (column.value || [])
            .filter((pair) => Array.isArray(pair) && pair.some((part) => part !== ''))
            .map((pair) => pair.filter((part) => part !== '').join(' -> '))
            .join(', ');
    }

    if (Array.isArray(column.value)) {
        const source = available.columns.find((candidate) => candidate.index === column.index);

        return column.value.map((value) => {
            const option = (source?.filterable_options || []).find((candidate) => String(candidate.value) === String(value));

            return option?.label ?? String(value);
        }).join('\u060C ');
    }

    const source = available.columns.find((candidate) => candidate.index === column.index);
    const option = (source?.filterable_options || []).find((candidate) => String(candidate.value) === String(column.value));

    return option?.label ?? String(column.value);
}

const chips = computed(() => filterColumns.value.filter(hasValue).map((column) => {
    const source = available.columns.find((candidate) => candidate.index === column.index);

    return {
        index: column.index,
        label: column.label || source?.label || column.index,
        text: chipText(column),
    };
}));

function flash(type, message) {
    if (! message) {
        return;
    }

    window.emitter?.emit('add-flash', { type, message });
}

function confirmAction(agree) {
    if (window.emitter && typeof window.emitter.emit === 'function') {
        window.emitter.emit('open-confirm-modal', { agree });
    } else if (window.confirm(labels.value.confirmQuestion || 'Are you sure?')) {
        agree();
    }
}

function http() {
    if (window.axios) {
        return window.axios;
    }

    const headers = { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json', 'X-CSRF-TOKEN': props.csrf };

    return {
        get: (url) => fetch(url, { headers, credentials: 'same-origin' }).then((response) => response.json().then((data) => ({ data }))),
        post: (url, data) => fetch(url, { method: 'POST', headers: { ...headers, 'Content-Type': 'application/json' }, credentials: 'same-origin', body: JSON.stringify(data) }).then((response) => response.json().then((payload) => ({ data: payload }))),
        put: (url, data) => fetch(url, { method: 'PUT', headers: { ...headers, 'Content-Type': 'application/json' }, credentials: 'same-origin', body: JSON.stringify(data) }).then((response) => response.json().then((payload) => ({ data: payload }))),
        patch: (url, data) => fetch(url, { method: 'PATCH', headers: { ...headers, 'Content-Type': 'application/json' }, credentials: 'same-origin', body: JSON.stringify(data) }).then((response) => response.json().then((payload) => ({ data: payload }))),
        delete: (url, config = {}) => fetch(url, { method: 'DELETE', headers: { ...headers, 'Content-Type': 'application/json' }, credentials: 'same-origin', body: JSON.stringify(config.data || {}) }).then((response) => response.json().then((payload) => ({ data: payload }))),
    };
}

function storedVisibility() {
    try {
        const all = JSON.parse(localStorage.getItem(COLUMN_STORAGE_KEY) || '{}') || {};

        return all[props.src] || {};
    } catch (error) {
        return {};
    }
}

function applyVisibility(columns) {
    const overrides = storedVisibility();
    const defaults = Array.isArray(props.defaultColumns) ? props.defaultColumns : null;

    return columns.map((column) => {
        let visibility = column.visibility !== false && column.visibility !== 0;

        if (defaults && visibility && ! defaults.includes(column.index)) {
            visibility = false;
        }

        if (Object.prototype.hasOwnProperty.call(overrides, column.index)) {
            visibility = Boolean(overrides[column.index]);
        }

        return { ...column, visibility };
    });
}

function toggleColumn(column, visibility) {
    available.columns = available.columns.map((candidate) => (candidate.index === column.index ? { ...candidate, visibility } : candidate));

    let all = {};

    try {
        all = JSON.parse(localStorage.getItem(COLUMN_STORAGE_KEY) || '{}') || {};
    } catch (error) {
        all = {};
    }

    all[props.src] = { ...(all[props.src] || {}), [column.index]: visibility };

    try {
        localStorage.setItem(COLUMN_STORAGE_KEY, JSON.stringify(all));
    } catch (error) {
        // Storage disabled: visibility still applies for this page.
    }
}

function appendParams(params, key, value) {
    if (Array.isArray(value)) {
        value.forEach((entry, index) => appendParams(params, `${ key }[${ index }]`, entry));

        return;
    }

    if (value !== null && typeof value === 'object') {
        Object.entries(value).forEach(([childKey, childValue]) => appendParams(params, `${ key }[${ childKey }]`, childValue));

        return;
    }

    if (value !== undefined) {
        params.append(key, value === null ? '' : String(value));
    }
}

function buildQuery() {
    const params = new URLSearchParams();

    params.append('pagination[page]', String(applied.pagination.page));
    params.append('pagination[per_page]', String(applied.pagination.perPage));

    if (applied.sort.column && applied.sort.order) {
        params.append('sort[column]', String(applied.sort.column));
        params.append('sort[order]', String(applied.sort.order));
    }

    (applied.filters.columns || []).forEach((column) => {
        if (hasValue(column)) {
            appendParams(params, `filters[${ column.index }]`, column.value);
        }
    });

    new URLSearchParams(window.location.search).forEach((value, key) => {
        if (! /^(pagination|sort|filters)\b/.test(key) && key !== 'search') {
            params.append(key, value);
        }
    });

    return params.toString();
}

function dispatchState() {
    const detail = {
        src: props.src,
        available: {
            id: available.id,
            columns: available.columns,
            actions: available.actions,
            mass_actions: available.massActions,
            records: available.records,
            meta: available.meta,
        },
        applied: clone(applied),
    };

    document.dispatchEvent(new CustomEvent('sijilna:datagrid-state', { detail }));
    window.emitter?.emit('change-datagrid', detail);
}

function persistState() {
    try {
        const list = JSON.parse(localStorage.getItem(STATE_STORAGE_KEY) || '[]') || [];
        const entry = { src: props.src, applied: clone(applied), requestCount: 1 };
        const next = list.some((item) => item.src === props.src)
            ? list.map((item) => (item.src === props.src ? { ...item, applied: clone(applied) } : item))
            : [...list, entry];

        localStorage.setItem(STATE_STORAGE_KEY, JSON.stringify(next));
    } catch (error) {
        // Storage disabled: state just does not persist.
    }
}

let requestToken = 0;

async function fetchData() {
    requestToken += 1;
    const token = requestToken;

    loading.value = true;
    error.value = '';

    try {
        const url = props.src + (props.src.includes('?') ? '&' : '?') + buildQuery();
        const response = await http().get(url, { headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' } });

        if (token !== requestToken) {
            return;
        }

        const json = response.data || {};

        available.id = json.id ?? available.id;
        available.columns = applyVisibility(json.columns || []);
        available.actions = json.actions || [];
        available.massActions = json.mass_actions || [];
        available.records = json.records || [];
        available.meta = json.meta || {};
        applied.pagination.page = available.meta.current_page ?? applied.pagination.page;
        applied.pagination.perPage = available.meta.per_page ?? applied.pagination.perPage;

        persistState();
        dispatchState();
    } catch (caught) {
        if (token === requestToken) {
            error.value = caught?.response?.data?.message || caught?.message || String(caught);
        }
    } finally {
        if (token === requestToken) {
            loading.value = false;
        }
    }
}

let searchTimer = null;

function setSearch(allColumn, value) {
    const rest = (applied.filters.columns || []).filter((column) => column.index !== 'all');

    applied.filters.columns = [{ index: 'all', value: value ? [value] : [] }, ...rest];
}

function onSearchInput(value) {
    search.value = value;
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => {
        setSearch('all', search.value);
        applied.pagination.page = 1;
        fetchData();
    }, 320);
}

function onSearchSubmit() {
    clearTimeout(searchTimer);
    setSearch('all', search.value);
    applied.pagination.page = 1;
    fetchData();
}

function onSort(column) {
    if (! column.sortable) {
        return;
    }

    if (applied.sort.column === column.index) {
        applied.sort.order = applied.sort.order === 'asc' ? 'desc' : 'asc';
    } else {
        applied.sort.column = column.index;
        applied.sort.order = 'asc';
    }

    applied.pagination.page = 1;
    fetchData();
}

function onPage(page) {
    applied.pagination.page = page;
    fetchData();
}

function onPerPage(perPage) {
    applied.pagination.perPage = perPage;
    applied.pagination.page = 1;
    fetchData();
}

function onToggleRow(record) {
    const id = primaryId(record);

    if (selected.value.includes(id)) {
        applied.massActions.indices = applied.massActions.indices.filter((item) => item !== id);
    } else {
        applied.massActions.indices = [...applied.massActions.indices, id];
    }
}

function onToggleAll() {
    const ids = pageIds.value;

    if (allSelected.value) {
        applied.massActions.indices = applied.massActions.indices.filter((id) => ! ids.includes(id));

        return;
    }

    applied.massActions.indices = Array.from(new Set([...applied.massActions.indices, ...ids]));
}

function clearSelection() {
    applied.massActions.indices = [];
}

function onAction(action) {
    const method = String(action.method || 'get').toLowerCase();

    if (method === 'get') {
        window.location.href = action.url;

        return;
    }

    confirmAction(() => {
        const client = http();
        const request = ['post', 'put', 'patch'].includes(method)
            ? client[method](action.url, {})
            : client.delete(action.url);

        request
            .then((response) => {
                flash('success', response.data?.message);
                fetchData();
            })
            .catch((caught) => {
                flash('error', caught?.response?.data?.message || '');
            });
    });
}

function onMassAction(action, option) {
    if (! action) {
        return;
    }

    if (! applied.massActions.indices.length) {
        flash('warning', labels.value.noRecordsSelected);

        return;
    }

    confirmAction(() => {
        const method = String(action.method || 'post').toLowerCase();
        const client = http();
        const payload = { indices: applied.massActions.indices, value: option?.value ?? null };
        const request = method === 'delete'
            ? client.delete(action.url, { data: { indices: applied.massActions.indices } })
            : client[method](action.url, payload);

        request
            .then((response) => {
                flash('success', response.data?.message);
                applied.massActions.indices = [];
                fetchData();
            })
            .catch((caught) => {
                flash('error', caught?.response?.data?.message || '');
                fetchData();
            });
    });
}

function onApplyFilters(columns) {
    setSearch('all', search.value);
    applied.filters.columns = [...applied.filters.columns.filter((column) => column.index === 'all'), ...columns];

    if (! columns.length) {
        applied.savedFilterId = null;
    }

    applied.pagination.page = 1;
    fetchData();
}

function onApplySavedFilter(filter) {
    if (! filter) {
        applied.savedFilterId = null;

        return;
    }

    const stored = filter.applied || {};

    applied.pagination = { ...applied.pagination, ...(stored.pagination || {}) };
    applied.sort = { column: null, order: null, ...(stored.sort || {}) };
    applied.filters = { columns: [{ index: 'all', value: [] }], ...(stored.filters || {}) };
    applied.filters.columns = applied.filters.columns?.length ? applied.filters.columns : [{ index: 'all', value: [] }];
    applied.savedFilterId = filter.id;

    const allColumn = applied.filters.columns.find((column) => column.index === 'all');
    search.value = allColumn?.value?.[0] || '';
    applied.pagination.page = stored.pagination?.page || 1;
    fetchData();
}

function clearAllFilters() {
    setSearch('all', search.value);
    applied.filters.columns = [{ index: 'all', value: search.value ? [search.value] : [] }];
    applied.savedFilterId = null;
    applied.pagination.page = 1;
    fetchData();
}

function removeChip(index) {
    applied.filters.columns = (applied.filters.columns || []).filter((column) => column.index !== index);

    if (! filterColumns.value.length) {
        applied.savedFilterId = null;
    }

    applied.pagination.page = 1;
    fetchData();
}

function moveSlots() {
    ['leftBefore', 'leftAfter', 'rightBefore', 'rightAfter'].forEach((key) => {
        const source = document.querySelector(`[data-datagrid-slot="${ key }-${ props.uid }"]`);
        const target = root.value?.querySelector(`[data-datagrid-slot-target="${ key }-${ props.uid }"]`);

        if (! source || ! target) {
            return;
        }

        while (source.firstChild) {
            target.appendChild(source.firstChild);
        }
    });
}

onMounted(() => {
    try {
        const list = JSON.parse(localStorage.getItem(STATE_STORAGE_KEY) || '[]') || [];
        const restored = list.find((entry) => entry.src === props.src);

        if (restored?.applied) {
            applied.pagination = { page: 1, perPage: 10, ...(restored.applied.pagination || {}) };
            applied.sort = { column: null, order: null, ...(restored.applied.sort || {}) };
            applied.filters = { columns: [{ index: 'all', value: [] }], ...(restored.applied.filters || {}) };
            applied.savedFilterId = restored.applied.savedFilterId ?? null;
        }
    } catch (error) {
        // Ignore malformed local state.
    }

    const urlSearch = new URLSearchParams(window.location.search).get('search');

    if (urlSearch) {
        search.value = urlSearch;
        setSearch('all', urlSearch);
        applied.pagination.page = 1;
    } else {
        search.value = applied.filters.columns.find((column) => column.index === 'all')?.value?.[0] || '';
    }

    moveSlots();
    fetchData();
});

onBeforeUnmount(() => clearTimeout(searchTimer));
</script>

<template>
    <section ref="root" class="t-datagrid" data-testid="datagrid" :dir="dir" :lang="locale" role="region" :aria-label="labels.tableLabel">
        <RecordTableToolbar
            :uid="uid"
            :labels="labels"
            :search="search"
            :filter-count="filterCount"
            :disabled="false"
            @update:search="onSearchInput"
            @search-submit="onSearchSubmit"
            @open-filter="showFilters = true"
        >
            <template #left-controls>
                <RecordTableColumnSettings
                    :columns="available.columns"
                    :labels="labels"
                    @toggle="toggleColumn"
                />
            </template>

            <template #right>
                <RecordTablePagination
                    :meta="available.meta"
                    :labels="labels"
                    @page="onPage"
                    @per-page="onPerPage"
                />
            </template>
        </RecordTableToolbar>

        <div v-if="chips.length || selected.length" class="t-datagrid__chips-bar" data-testid="datagrid.chips-bar">
            <div v-if="chips.length" class="t-datagrid__chips" data-testid="datagrid.chips">
                <UiTag v-for="chip in chips" :key="chip.index" tone="blue" class="t-chip" testid="datagrid.chip">
                    <span class="t-chip__label">
                        <span v-html="chip.label"></span>: {{ chip.text }}
                    </span>
                    <button
                        type="button"
                        class="t-chip__remove"
                        data-testid="datagrid.chip.remove"
                        :aria-label="labels.removeFilter"
                        :title="labels.removeFilter"
                        @click="removeChip(chip.index)"
                    >
                        <UiIcon name="close" :size="10" :stroke-width="2.4" />
                    </button>
                </UiTag>
                <button type="button" class="t-chip-clear" data-testid="datagrid.chip.clear" @click="clearAllFilters">
                    {{ labels.clearAll }}
                </button>
            </div>
        </div>

        <div v-if="error" class="t-datagrid__error" role="alert">{{ error }}</div>

        <div class="t-datagrid__scroll" data-testid="datagrid.scroll">
            <div class="t-datagrid__table" data-testid="datagrid.table" role="grid" :aria-rowcount="available.meta.total ?? available.records.length">
                <div
                    class="t-datagrid__row t-datagrid__head row"
                    data-testid="datagrid.head"
                    role="row"
                    :style="{ '--t-grid-template': gridTemplate }"
                >
                    <RecordTableCheckboxCell
                        :checked="allSelected"
                        :indeterminate="someSelected"
                        :label="labels.selectAll"
                        header
                        @toggle="onToggleAll"
                    />

                    <RecordTableHeaderCell
                        v-for="column in visibleColumns"
                        :key="column.index"
                        :column="column"
                        :active="applied.sort.column === column.index"
                        :order="applied.sort.order"
                        :is-identity="column.index === identityIndex"
                        :labels="labels"
                        @sort="onSort"
                    />

                    <div v-if="hasActions" class="t-datagrid__head-cell t-datagrid__actions-head" role="columnheader">
                        <span class="sr-only">{{ labels.actions }}</span>
                    </div>
                </div>

                <div v-if="loading && ! available.records.length" class="t-datagrid__state">
                    <RecordTableEmptyState :loading="true" :labels="labels" />
                </div>

                <div v-else-if="! available.records.length" class="t-datagrid__state">
                    <RecordTableEmptyState :labels="labels" />
                </div>

                <template v-else>
                    <RecordTableRow
                        v-for="record in available.records"
                        :key="primaryId(record)"
                        :record="record"
                        :columns="visibleColumns"
                        :identity-index="identityIndex"
                        :grid-template="gridTemplate"
                        :selected="selected.includes(primaryId(record))"
                        :actions="record.actions || []"
                        :labels="labels"
                        @toggle="onToggleRow"
                        @action="onAction"
                    />
                </template>
            </div>
        </div>

        <div v-if="selected.length" class="t-datagrid__selection-bar" data-testid="datagrid.selection-bar">
            <RecordTableMassActions
                :actions="available.massActions"
                :count="selected.length"
                :labels="labels"
                @clear="clearSelection"
                @perform="onMassAction"
            />
        </div>

        <RecordTableFilterPanel
            v-if="showFilters"
            :available="available"
            :applied="applied"
            :labels="labels"
            :urls="urls"
            :src="src"
            :csrf="csrf"
            @apply="onApplyFilters"
            @apply-saved="onApplySavedFilter"
            @close="showFilters = false"
        />
    </section>
</template>
