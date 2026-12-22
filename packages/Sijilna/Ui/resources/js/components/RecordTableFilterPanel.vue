<script setup>
import { onMounted, reactive, ref } from 'vue';
import UiIcon from './UiIcon.vue';
import UiModal from './UiModal.vue';
import UiTag from './UiTag.vue';

const props = defineProps({
    available: { type: Object, default: () => ({}) },
    applied: { type: Object, default: () => ({ filters: { columns: [] }, savedFilterId: null }) },
    labels: { type: Object, default: () => ({}) },
    urls: { type: Object, default: () => ({}) },
    src: { type: String, default: '' },
    csrf: { type: String, default: '' },
});

const emit = defineEmits(['apply', 'apply-saved', 'close', 'saved-changed']);

const draft = ref([]);
const savedFilters = ref([]);
const showSave = ref(false);
const saveName = ref('');
const saveError = ref('');
const saving = ref(false);
const searches = reactive({});

function clone(value) {
    return JSON.parse(JSON.stringify(value ?? null));
}

function nonAllColumns() {
    return (props.applied?.filters?.columns || [])
        .filter((column) => column.index !== 'all')
        .map((column) => clone(column));
}

draft.value = nonAllColumns();

function http() {
    if (window.axios) {
        return window.axios;
    }

    const headers = { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json', 'X-CSRF-TOKEN': props.csrf };

    return {
        get: (url, config = {}) => fetch(url + '?' + new URLSearchParams(config.params || {}).toString(), { headers, credentials: 'same-origin' }).then((response) => response.json().then((data) => ({ data, status: response.status, response: { data, status: response.status } }))),
        post: (url, data) => fetch(url, { method: 'POST', headers: { ...headers, 'Content-Type': 'application/json' }, credentials: 'same-origin', body: JSON.stringify(data) }).then((response) => response.json().then((payload) => ({ data: payload, response: { data: payload, status: response.status } }))),
        delete: (url) => fetch(url, { method: 'DELETE', headers, credentials: 'same-origin' }).then((response) => response.json().then((payload) => ({ data: payload, response: { data: payload, status: response.status } }))),
    };
}

function flash(type, message) {
    window.emitter?.emit('add-flash', { type, message });
}

function confirmThen(callback) {
    if (window.emitter && typeof window.emitter.emit === 'function') {
        window.emitter.emit('open-confirm-modal', { agree: callback });
    } else if (window.confirm(props.labels.confirmQuestion || 'Are you sure?')) {
        callback();
    }
}

function loadSavedFilters() {
    if (! props.urls.savedFilters) {
        return;
    }

    http().get(props.urls.savedFilters, { params: { src: props.src } })
        .then((response) => {
            savedFilters.value = response.data?.data ?? [];
        })
        .catch(() => {});
}

onMounted(loadSavedFilters);

function findColumn(index) {
    return draft.value.find((column) => column.index === index);
}

function columnFor(column) {
    let applied = findColumn(column.index);

    if (! applied) {
        applied = {
            index: column.index,
            label: column.label,
            type: column.type,
            value: column.allow_multiple_values && column.type !== 'date' && column.type !== 'datetime' ? [] : '',
            allow_multiple_values: Boolean(column.allow_multiple_values),
        };
        draft.value.push(applied);
    }

    return applied;
}

function hasValue(column) {
    if (! column) {
        return false;
    }

    if (column.type === 'date' || column.type === 'datetime') {
        if (typeof column.value === 'string') {
            return column.value !== '';
        }

        return Array.isArray(column.value) && column.value.some((pair) => Array.isArray(pair) && pair.some((part) => part !== ''));
    }

    if (Array.isArray(column.value)) {
        return column.value.length > 0;
    }

    return column.value !== '' && column.value !== null && column.value !== undefined;
}

function appliedColumns() {
    return draft.value.filter(hasValue);
}

function hasApplied(index) {
    return hasValue(findColumn(index));
}

function appliedValues(index) {
    const column = findColumn(index);

    if (! column) {
        return [];
    }

    if (column.type === 'date' || column.type === 'datetime') {
        if (typeof column.value === 'string') {
            const availableColumn = (props.available.columns || []).find((candidate) => candidate.index === index);
            const option = (availableColumn?.filterable_options || []).find((candidate) => candidate.name === column.value);

            return [option?.label ?? column.value];
        }

        return (column.value || [])
            .filter((pair) => Array.isArray(pair) && pair.some((part) => part !== ''))
            .map((pair) => pair.filter((part) => part !== '').join(' -> '));
    }

    if (Array.isArray(column.value)) {
        return column.value.map((value) => labelFor(index, value));
    }

    return [labelFor(index, column.value)];
}

function labelFor(index, value) {
    const availableColumn = (props.available.columns || []).find((candidate) => candidate.index === index);
    const option = (availableColumn?.filterable_options || []).find((candidate) => String(candidate.value) === String(value));

    return option?.label ?? String(value);
}

function removeColumn(index) {
    draft.value = draft.value.filter((column) => column.index !== index);
}

function removeValue(index, value) {
    const column = findColumn(index);

    if (! column) {
        return;
    }

    if (column.type === 'date' || column.type === 'datetime') {
        removeColumn(index);

        return;
    }

    if (Array.isArray(column.value)) {
        column.value = column.value.filter((item) => item !== value);

        if (! column.value.length) {
            removeColumn(index);
        }

        return;
    }

    removeColumn(index);
}

function addValue(column, value) {
    if (value === undefined || value === null || value === '') {
        return;
    }

    if (column.allow_multiple_values && column.type !== 'date' && column.type !== 'datetime') {
        const applied = columnFor(column);
        applied.value = Array.isArray(applied.value) ? applied.value : [];

        if (! applied.value.some((item) => String(item) === String(value))) {
            applied.value = [...applied.value, value];
        }

        return;
    }

    const applied = columnFor(column);
    applied.value = value;
}

function toggleOption(column, option) {
    const applied = findColumn(column.index);
    const current = applied?.value;

    if (Array.isArray(current) && current.some((item) => String(item) === String(option.value))) {
        removeValue(column.index, option.value);
    } else if (String(current) === String(option.value) && ! Array.isArray(current)) {
        removeColumn(column.index);
    } else {
        addValue(column, option.value);
    }
}

function optionActive(column, option) {
    const current = findColumn(column.index)?.value;

    if (Array.isArray(current)) {
        return current.some((item) => String(item) === String(option.value));
    }

    return String(current ?? '') === String(option.value);
}

function quickRange(column, option) {
    const current = findColumn(column.index);

    if (current && current.value === option.name) {
        removeColumn(column.index);

        return;
    }

    columnFor(column).value = option.name;
}

function quickRangeActive(column, option) {
    return findColumn(column.index)?.value === option.name;
}

function ensureRange(column) {
    const applied = columnFor(column);

    if (! Array.isArray(applied.value) || ! Array.isArray(applied.value[0])) {
        applied.value = [['', '']];
    }

    return applied;
}

function rangePart(column, part) {
    const applied = findColumn(column.index);

    if (! applied || ! Array.isArray(applied.value) || ! Array.isArray(applied.value[0])) {
        return typeof applied?.value === 'string' ? '' : '';
    }

    return applied.value[0][part] ?? '';
}

function setRange(column, part, value) {
    const applied = ensureRange(column);
    applied.value[0][part] = value;

    if (! applied.value[0].some((entry) => entry !== '')) {
        removeColumn(column.index);
    }
}

function addText(column, event) {
    const value = event.target.value;

    if (value === '') {
        removeColumn(column.index);

        return;
    }

    addValue(column, value);
    event.target.value = '';
}

function searchState(column) {
    if (! searches[column.index]) {
        searches[column.index] = { query: '', options: [], searched: false, loading: false };
    }

    return searches[column.index];
}

let searchTimer = null;

function searchOptions(column, value) {
    const state = searchState(column);
    state.query = value;

    if (value.length < 2) {
        state.options = [];
        state.searched = false;

        return;
    }

    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => {
        state.loading = true;
        http().get(props.urls.lookup, { params: { datagrid_id: props.available.id, column: column.index, search: value } })
            .then((response) => {
                state.options = (response.data || []).map((option) => ({ label: option.label, value: option.value }));
                state.searched = true;
            })
            .catch(() => {
                state.options = [];
                state.searched = true;
            })
            .finally(() => {
                state.loading = false;
            });
    }, 280);
}

function clearAll() {
    draft.value = [];
}

function apply() {
    emit('apply', appliedColumns().map((column) => clone(column)));
    emit('close');
}

function applySaved(filter) {
    emit('apply-saved', filter);
    emit('close');
}

function deleteSaved(filter) {
    confirmThen(() => {
        http().delete(props.urls.savedFiltersDestroy.replace(':id', String(filter.id)))
            .then((response) => {
                flash('success', response.data?.message || '');
                savedFilters.value = savedFilters.value.filter((item) => item.id !== filter.id);
                emit('saved-changed');
            })
            .catch(() => flash('error', props.labels.deleteError || ''));
    });
}

function openSave() {
    saveError.value = '';
    const active = savedFilters.value.find((filter) => filter.id === props.applied?.savedFilterId);
    saveName.value = active?.name || '';
    showSave.value = true;
}

function persistSavedFilter() {
    if (! saveName.value.trim()) {
        saveError.value = props.labels.nameRequired || '';

        return;
    }

    saving.value = true;
    saveError.value = '';

    const applied = clone(props.applied);
    applied.filters = applied.filters || { columns: [] };
    applied.filters.columns = appliedColumns();

    const id = props.applied?.savedFilterId;
    const payload = { src: props.src, name: saveName.value.trim(), applied };

    if (id) {
        payload._method = 'PUT';
    }

    http().post(id ? props.urls.savedFiltersUpdate.replace(':id', String(id)) : props.urls.savedFiltersStore, payload)
        .then((response) => {
            const saved = response.data?.data;

            if (saved) {
                if (id) {
                    savedFilters.value = savedFilters.value.map((item) => (String(item.id) === String(saved.id) ? saved : item));
                } else {
                    savedFilters.value = [...savedFilters.value, saved];
                }
            }

            flash('success', response.data?.message || '');
            showSave.value = false;
            emit('saved-changed', saved);
        })
        .catch((error) => {
            const errors = error?.response?.data?.errors;

            saveError.value = errors ? Object.values(errors).flat()[0] : (error?.response?.data?.message || '');
            flash('error', saveError.value);
        })
        .finally(() => {
            saving.value = false;
        });
}
</script>

<template>
    <UiModal
        :model-value="true"
        testid="datagrid.filters"
        size="lg"
        :title="showSave ? (applied.savedFilterId ? labels.updateFilter : labels.createNewFilter) : labels.filters"
        :labels="labels"
        @update:model-value="emit('close')"
    >
        <template v-if="! showSave">
            <section v-if="savedFilters.length" class="t-filter__section">
                <h3 class="t-filter__section-title">{{ labels.quickFilters }}</h3>
                <ul class="t-filter__saved">
                    <li
                        v-for="filter in savedFilters"
                        :key="filter.id"
                        class="t-filter__saved-row"
                        :class="{ 't-filter__saved-row--active': applied.savedFilterId == filter.id }"
                    >
                        <button type="button" class="t-filter__saved-name" @click="applySaved(filter)">
                            {{ filter.name }}
                        </button>
                        <button
                            type="button"
                            class="t-icon-btn t-icon-btn--sm"
                            :aria-label="labels.deleteFilter"
                            :title="labels.deleteFilter"
                            @click.stop="deleteSaved(filter)"
                        >
                            <UiIcon name="close" :size="12" :stroke-width="2" />
                        </button>
                    </li>
                </ul>
            </section>

            <section class="t-filter__section">
                <h3 class="t-filter__section-title">{{ labels.customFilters }}</h3>

                <div v-for="column in available.columns" :key="column.index">
                    <div v-if="column.filterable" class="t-filter__group">
                        <div class="t-filter__group-head">
                            <span class="t-filter__label" v-html="column.label"></span>
                            <button
                                v-if="hasApplied(column.index)"
                                type="button"
                                class="t-filter__clear"
                                @click="removeColumn(column.index)"
                            >
                                {{ labels.clearAll }}
                            </button>
                        </div>

                        <template v-if="column.type === 'date' || column.type === 'datetime' || column.filterable_type === 'date_range' || column.filterable_type === 'datetime_range'">
                            <div v-if="column.filterable_options && column.filterable_options.length" class="t-filter__quick-grid">
                                <button
                                    v-for="option in column.filterable_options"
                                    :key="option.name"
                                    type="button"
                                    class="t-filter__quick"
                                    :class="{ 't-filter__quick--active': quickRangeActive(column, option) }"
                                    @click="quickRange(column, option)"
                                >
                                    {{ option.label }}
                                </button>
                            </div>

                            <div class="t-filter__range">
                                <input
                                    :type="column.type === 'datetime' ? 'datetime-local' : 'date'"
                                    class="t-filter__input"
                                    :aria-label="labels.from"
                                    :placeholder="labels.from"
                                    :value="rangePart(column, 0)"
                                    @change="setRange(column, 0, $event.target.value)"
                                >
                                <input
                                    :type="column.type === 'datetime' ? 'datetime-local' : 'date'"
                                    class="t-filter__input"
                                    :aria-label="labels.to"
                                    :placeholder="labels.to"
                                    :value="rangePart(column, 1)"
                                    @change="setRange(column, 1, $event.target.value)"
                                >
                            </div>
                        </template>

                        <template v-else-if="column.filterable_type === 'dropdown'">
                            <div class="t-filter__options">
                                <button
                                    v-for="option in column.filterable_options"
                                    :key="option.value"
                                    type="button"
                                    class="t-filter__option"
                                    data-testid="datagrid.filters.option"
                                    :data-value="option.value"
                                    :class="{ 't-filter__option--active': optionActive(column, option) }"
                                    @click="toggleOption(column, option)"
                                >
                                    {{ option.label }}
                                </button>
                            </div>
                        </template>

                        <template v-else-if="column.filterable_type === 'searchable_dropdown'">
                            <input
                                type="text"
                                class="t-filter__input"
                                :aria-label="column.label"
                                :placeholder="labels.searchableHint"
                                :value="searchState(column).query"
                                @input="searchOptions(column, $event.target.value)"
                            >
                            <ul v-if="searchState(column).searched" class="t-filter__results">
                                <li v-if="! searchState(column).options.length" class="t-filter__result-empty">
                                    {{ labels.noResults }}
                                </li>
                                <li v-for="option in searchState(column).options" :key="option.value">
                                    <button type="button" class="t-filter__result" @click="addValue(column, option.value)">
                                        {{ option.label }}
                                    </button>
                                </li>
                            </ul>
                        </template>

                        <template v-else>
                            <input
                                type="text"
                                class="t-filter__input"
                                :aria-label="column.label"
                                :placeholder="column.label"
                                @keydown.enter.prevent="addText(column, $event)"
                                @change="addText(column, $event)"
                            >
                        </template>

                        <div v-if="appliedValues(column.index).length" class="t-filter__chips">
                            <UiTag
                                v-for="(value, index) in appliedValues(column.index)"
                                :key="`${column.index}-${index}`"
                                tone="blue"
                                class="t-chip"
                            >
                                {{ value }}
                                <button
                                    type="button"
                                    class="t-chip__remove"
                                    :aria-label="labels.removeFilter"
                                    @click="removeValue(column.index, findColumn(column.index)?.value?.[index] ?? findColumn(column.index)?.value)"
                                >
                                    <UiIcon name="close" :size="10" :stroke-width="2.4" />
                                </button>
                            </UiTag>
                        </div>
                    </div>
                </div>
            </section>
        </template>

        <template v-else>
            <div class="t-filter__save">
                <label class="t-filter__field">
                    <span class="t-filter__label">{{ labels.filterName }}</span>
                    <input
                        v-model="saveName"
                        type="text"
                        class="t-filter__input"
                        :aria-label="labels.filterName"
                        :placeholder="labels.filterName"
                        :disabled="saving"
                        @keydown.enter.prevent="persistSavedFilter"
                    >
                </label>
                <p v-if="saveError" class="t-filter__error" role="alert">{{ saveError }}</p>
            </div>
        </template>

        <template #footer>
            <template v-if="! showSave">
                <button v-if="appliedColumns().length" type="button" class="t-btn t-btn--tertiary" data-testid="datagrid.filters.clear-all" @click="clearAll">
                    {{ labels.clearAll }}
                </button>
                <button
                    v-if="appliedColumns().length"
                    type="button"
                    class="t-btn t-btn--secondary"
                    data-testid="datagrid.filters.save"
                    @click="openSave"
                >
                    {{ applied.savedFilterId ? labels.updateFilter : labels.saveFilter }}
                </button>
                <button type="button" class="t-btn t-btn--primary" data-testid="datagrid.filters.apply" @click="apply">
                    {{ labels.applyFilters }}
                </button>
            </template>
            <template v-else>
                <button type="button" class="t-btn t-btn--tertiary" @click="showSave = false">
                    {{ labels.back }}
                </button>
                <button
                    type="button"
                    class="t-btn t-btn--primary"
                    :disabled="saving || ! appliedColumns().length"
                    @click="persistSavedFilter"
                >
                    {{ applied.savedFilterId ? labels.updateFilter : labels.saveBtn }}
                </button>
            </template>
        </template>
    </UiModal>
</template>
