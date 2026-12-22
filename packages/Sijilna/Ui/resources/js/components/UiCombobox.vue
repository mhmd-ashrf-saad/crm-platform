<script setup>
import { computed, nextTick, ref, watch } from 'vue';
import UiGlyph from './UiGlyph.vue';

const props = defineProps({
    modelValue: { type: Object, default: () => null },
    src: { type: String, default: '' },
    searchParam: { type: String, default: 'query' },
    placeholder: { type: String, default: '' },
    labels: { type: Object, default: () => ({}) },
    canAddNew: { type: Boolean, default: false },
    disabled: { type: Boolean, default: false },
    id: { type: String, default: '' },
    testid: { type: String, default: '' },
});
const emit = defineEmits(['update:modelValue', 'selected']);

const open = ref(false);
const query = ref('');
const results = ref([]);
const loading = ref(false);
const activeIndex = ref(-1);
const input = ref(null);
let seq = 0;

const selectedName = computed(() => props.modelValue?.name || '');

function normalize(items) {
    return (Array.isArray(items) ? items : []).map((item) => ({
        id: item.id ?? item.value ?? '',
        value: item.value ?? item.id ?? '',
        name: item.name ?? item.label ?? '',
    }));
}

async function search() {
    if (!props.src) {
        return;
    }

    const current = ++seq;
    const params = new URLSearchParams({ [props.searchParam]: query.value });

    loading.value = true;

    try {
        const response = await window.axios.get(`${props.src}${props.src.includes('?') ? '&' : '?'}${params}`);
        const payload = response.data?.data ?? response.data;

        if (current === seq) {
            results.value = normalize(payload);
        }
    } catch (error) {
        if (current === seq) {
            results.value = [];
        }
    } finally {
        if (current === seq) {
            loading.value = false;
        }
    }
}

function show() {
    if (props.disabled) {
        return;
    }

    open.value = true;
    activeIndex.value = -1;
    search();

    nextTick(() => input.value?.focus());
}

function toggle() {
    if (open.value) {
        open.value = false;

        return;
    }

    show();
}

function pick(item) {
    emit('update:modelValue', item);
    emit('selected', item);
    open.value = false;
    query.value = '';
}

function addNew() {
    if (!query.value.trim()) {
        return;
    }

    pick({ id: '', value: '', name: query.value.trim() });
}

function onKeydown(event) {
    if (event.key === 'Escape') {
        open.value = false;

        return;
    }

    if (event.key === 'ArrowDown') {
        event.preventDefault();
        activeIndex.value = Math.min(activeIndex.value + 1, results.value.length - 1 + (props.canAddNew ? 1 : 0));

        return;
    }

    if (event.key === 'ArrowUp') {
        event.preventDefault();
        activeIndex.value = Math.max(activeIndex.value - 1, -1);

        return;
    }

    if (event.key === 'Enter') {
        event.preventDefault();

        if (activeIndex.value >= 0 && results.value[activeIndex.value]) {
            pick(results.value[activeIndex.value]);
        } else if (activeIndex.value === results.value.length && props.canAddNew) {
            addNew();
        }
    }
}

watch(query, () => {
    if (open.value) {
        search();
    }
});

function onFocusOut(event) {
    if (!event.currentTarget.contains(event.relatedTarget)) {
        open.value = false;
    }
}
</script>

<template>
    <div class="t-lookup" :data-testid="testid || undefined" @focusout="onFocusOut" @keydown="onKeydown">
        <button
            :id="id || undefined"
            :data-testid="testid ? testid + '.control' : undefined"
            type="button"
            class="t-lookup__control"
            :disabled="disabled"
            :aria-expanded="open ? 'true' : 'false'"
            aria-haspopup="listbox"
            @click="toggle"
        >
            <span class="t-lookup__value" :class="{ 't-lookup__placeholder': !selectedName }">
                {{ selectedName || placeholder }}
            </span>
            <UiGlyph :name="open ? 'chevron-up' : 'chevron-down'" :size="16" />
        </button>

        <div v-if="open" class="t-lookup__panel" :data-testid="testid ? testid + '.panel' : undefined">
            <input
                ref="input"
                v-model="query"
                type="text"
                class="t-input"
                :data-testid="testid ? testid + '.search' : undefined"
                :placeholder="labels.search || placeholder"
                :aria-label="labels.search || placeholder"
            />

            <ul class="t-lookup__list" role="listbox">
                <li v-for="(item, index) in results" :key="item.id || index">
                    <button
                        type="button"
                        role="option"
                        :data-testid="testid ? testid + '.option' : undefined"
                        class="t-lookup__option"
                        :class="{ 't-lookup__option--active': index === activeIndex }"
                        :aria-selected="index === activeIndex"
                        @click="pick(item)"
                    >
                        {{ item.name }}
                    </button>
                </li>

                <li v-if="!loading && !results.length && !(canAddNew && query.trim())" class="t-lookup__empty">
                    {{ labels.empty || '' }}
                </li>

                <li v-if="canAddNew && query.trim()">
                    <button
                        type="button"
                        class="t-lookup__option"
                        :class="{ 't-lookup__option--active': activeIndex === results.length }"
                        @click="addNew"
                    >
                        <UiGlyph name="plus" :size="14" />
                        {{ labels.addNew || query }}
                    </button>
                </li>
            </ul>
        </div>
    </div>
</template>
