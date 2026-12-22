<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import UiField from './UiField.vue';
import UiIcon from './UiIcon.vue';
import { requestJson } from '../lib/http.js';

const props = defineProps({
    id: { type: String, default: '' },
    name: { type: String, required: true },
    label: { type: String, default: '' },
    modelValue: { type: Object, default: () => ({ id: '', name: '' }) },
    endpoints: { type: Object, required: true },
    lookup: { type: String, default: '' },
    placeholder: { type: String, default: '' },
    searchPlaceholder: { type: String, default: '' },
    searchLabel: { type: String, default: 'Search...' },
    loadingLabel: { type: String, default: 'Loading...' },
    noResultsLabel: { type: String, default: 'No Results Found' },
    clearLabel: { type: String, default: 'Clear' },
    labelKey: { type: String, default: 'name' },
    required: { type: Boolean, default: false },
    error: { type: String, default: '' },
    hint: { type: String, default: '' },
    hideLabel: { type: Boolean, default: false },
    testid: { type: String, default: '' },
});

const emit = defineEmits(['update:modelValue', 'select']);

const open = ref(false);
const root = ref(null);
const trigger = ref(null);
const searchInput = ref(null);
const term = ref('');
const results = ref([]);
const loading = ref(false);
const activeIndex = ref(0);
const requestSeq = ref(0);
let debounceTimer = null;

const triggerId = computed(() => (props.id || props.name) + '-trigger');
const selected = computed(() => (props.modelValue && props.modelValue.id ? props.modelValue : null));
const selectedId = computed(() => (selected.value ? String(selected.value.id) : ''));
const listId = computed(() => props.name + '-listbox');

function optionId(index) {
    return props.name + '-option-' + index;
}

function close(focusTrigger = true) {
    open.value = false;

    if (focusTrigger) {
        trigger.value?.focus();
    }
}

function openPanel() {
    if (open.value) {
        return;
    }

    open.value = true;
    term.value = '';
    activeIndex.value = 0;
    results.value = [];
    fetchResults('');

    nextTick(() => searchInput.value?.focus());
}

function toggle() {
    if (open.value) {
        close();
    } else {
        openPanel();
    }
}

function scheduleSearch() {
    clearTimeout(debounceTimer);
    debounceTimer = setTimeout(() => fetchResults(term.value), 250);
}

async function fetchResults(query) {
    const seq = ++requestSeq.value;
    const trimmed = (query || '').trim();

    loading.value = true;

    try {
        const payload = await requestJson(props.endpoints.search, {
            params: { query: trimmed, limit: trimmed ? 20 : 8 },
        });

        if (seq !== requestSeq.value) {
            return;
        }

        const list = Array.isArray(payload) ? payload : (Array.isArray(payload?.data) ? payload.data : []);

        results.value = list.map((item) => ({ ...item, id: String(item.id), name: item[props.labelKey] ?? item.name ?? '' }));
        activeIndex.value = 0;
    } catch (error) {
        if (seq === requestSeq.value) {
            results.value = [];
        }
    } finally {
        if (seq === requestSeq.value) {
            loading.value = false;
        }
    }
}

function select(item) {
    const picked = { ...item, id: String(item.id ?? ''), name: item[props.labelKey] ?? item.name ?? '' };

    emit('update:modelValue', picked);
    emit('select', picked);
    close();
}

function clear() {
    const empty = { id: '', name: '' };

    emit('update:modelValue', empty);
    emit('select', empty);
}

function onSearchKeydown(event) {
    if (event.key === 'ArrowDown') {
        event.preventDefault();

        if (results.value.length) {
            activeIndex.value = (activeIndex.value + 1) % results.value.length;
        }
    } else if (event.key === 'ArrowUp') {
        event.preventDefault();

        if (results.value.length) {
            activeIndex.value = (activeIndex.value - 1 + results.value.length) % results.value.length;
        }
    } else if (event.key === 'Enter') {
        event.preventDefault();

        if (results.value[activeIndex.value]) {
            select(results.value[activeIndex.value]);
        }
    } else if (event.key === 'Escape') {
        event.preventDefault();
        event.stopPropagation();
        close();
    }
}

function onDocumentClick(event) {
    if (open.value && root.value && ! root.value.contains(event.target)) {
        close(false);
    }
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

onBeforeUnmount(() => {
    clearTimeout(debounceTimer);
    document.removeEventListener('mousedown', onDocumentClick, true);
});
</script>

<template>
    <UiField
        :id="triggerId"
        :name="name"
        :label="label"
        :required="required"
        :error="error"
        :hint="hint"
        :hide-label="hideLabel"
    >
        <template #default="{ describedBy, invalid }">
            <div ref="root" class="t-relation" :data-testid="testid || undefined" :data-relation="lookup || undefined">
                <input type="hidden" :name="name" :value="selectedId" />

                <button
                    :id="triggerId"
                    ref="trigger"
                    type="button"
                    class="t-relation__trigger"
                    :data-testid="testid ? testid + '.trigger' : undefined"
                    :class="{ 't-relation__trigger--empty': ! selectedId }"
                    :aria-describedby="describedBy"
                    :aria-invalid="invalid || undefined"
                    aria-haspopup="listbox"
                    :aria-expanded="open ? 'true' : 'false'"
                    @click="toggle"
                    @keydown.down.prevent="openPanel"
                >
                    <span class="t-relation__value">{{ selected ? selected.name : placeholder }}</span>

                    <span class="t-relation__icons">
                        <span
                            v-if="selected"
                            class="t-relation__clear"
                            role="button"
                            tabindex="0"
                            :aria-label="clearLabel"
                            @click.stop="clear"
                            @keydown.enter.stop.prevent="clear"
                            @keydown.space.stop.prevent="clear"
                        >
                            <UiIcon name="close" :size="14" />
                        </span>

                        <UiIcon name="chevron-down" :size="16" />
                    </span>
                </button>

                <div v-if="open" class="t-relation__panel">
                    <input
                        ref="searchInput"
                        v-model="term"
                        type="text"
                        class="t-input t-relation__search"
                        :data-testid="testid ? testid + '.search' : undefined"
                        :placeholder="searchPlaceholder || searchLabel"
                        :aria-label="searchLabel"
                        :aria-controls="listId"
                        :aria-activedescendant="results.length ? optionId(activeIndex) : undefined"
                        autocomplete="off"
                        @input="scheduleSearch"
                        @keydown="onSearchKeydown"
                    />

                    <ul :id="listId" class="t-relation__list" role="listbox" :aria-label="label || placeholder">
                        <li v-if="loading" class="t-relation__status" role="presentation">{{ loadingLabel }}</li>

                        <template v-else-if="results.length">
                            <li
                                v-for="(item, index) in results"
                                :id="optionId(index)"
                                :key="item.id"
                                role="option"
                                :data-testid="testid ? testid + '.option' : undefined"
                                class="t-relation__option"
                                :class="{
                                    't-relation__option--active': index === activeIndex,
                                    't-relation__option--selected': String(item.id) === selectedId,
                                }"
                                :aria-selected="String(item.id) === selectedId ? 'true' : 'false'"
                                @mousedown.prevent="select(item)"
                                @mouseenter="activeIndex = index"
                            >
                                <span>{{ item.name }}</span>
                            </li>
                        </template>

                        <li v-else class="t-relation__status" role="presentation">{{ noResultsLabel }}</li>
                    </ul>
                </div>
            </div>
        </template>
    </UiField>
</template>
