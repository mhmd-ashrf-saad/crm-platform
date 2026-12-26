<script setup>
import { nextTick, onBeforeUnmount, ref, watch } from 'vue';
import UiGlyph from '../components/UiGlyph.vue';

const props = defineProps({
    attachEndpoint: { type: String, required: true },
    detachEndpoint: { type: String, required: true },
    tags: { type: Array, default: () => [] },
    permissions: { type: Object, default: () => ({}) },
    labels: { type: Object, default: () => ({}) },
    routes: { type: Object, required: true },
});

const localTags = ref(props.tags.map((tag) => ({ ...tag })));
const open = ref(false);
const confirmOpen = ref(false);
const popoverId = 'lead-tags-popover';
const toggleButton = ref(null);
const query = ref('');
const results = ref([]);
const loading = ref(false);
const busy = ref(false);
let seq = 0;

const palette = ['#FEE2E2', '#FEF3C7', '#DCFCE7', '#DBEAFE', '#EDE9FE', '#FCE7F3'];

function emitFlash(type, message) {
    window.emitter?.emit('add-flash', { type, message });
}

function closePopup(returnFocus = false) {
    open.value = false;

    if (returnFocus) {
        nextTick(() => toggleButton.value?.focus());
    }
}

function onPopupEscape(event) {
    if (! open.value || confirmOpen.value || event.defaultPrevented) {
        return;
    }

    event.preventDefault();
    event.stopPropagation();
    closePopup(true);
}

function onDocumentKeydown(event) {
    if (event.key === 'Escape') {
        onPopupEscape(event);
    }
}

watch(open, (isOpen) => {
    if (isOpen) {
        document.addEventListener('keydown', onDocumentKeydown);
    } else {
        document.removeEventListener('keydown', onDocumentKeydown);
    }
});

onBeforeUnmount(() => {
    document.removeEventListener('keydown', onDocumentKeydown);
});

function contrastText(hex) {
    const value = String(hex || '').replace('#', '');

    if (!/^[0-9a-fA-F]{6}$/.test(value) && !/^[0-9a-fA-F]{3}$/.test(value)) {
        return '#1f1f1f';
    }

    const full = value.length === 3 ? value.split('').map((c) => c + c).join('') : value;
    const rgb = [0, 2, 4].map((offset) => parseInt(full.slice(offset, offset + 2), 16) / 255);
    const linear = rgb.map((channel) => (channel <= 0.03928 ? channel / 12.92 : ((channel + 0.055) / 1.055) ** 2.4));
    const luminance = 0.2126 * linear[0] + 0.7152 * linear[1] + 0.0722 * linear[2];

    return luminance > 0.45 ? '#1f1f1f' : '#ffffff';
}

function colorFor(tag) {
    return tag.color || palette[0];
}

function search(value) {
    query.value = value;
    results.value = [];

    if (value.trim().length < 2) {
        loading.value = false;

        return;
    }

    const current = ++seq;

    loading.value = true;

    window.axios
        .get(props.routes.search, { params: { search: 'name:' + value.trim(), searchFields: 'name:like' } })
        .then((response) => {
            if (current !== seq) {
                return;
            }

            const existing = localTags.value.map((tag) => tag.id);

            results.value = (response.data?.data ?? response.data ?? []).filter((tag) => !existing.includes(tag.id));
        })
        .catch(() => {
            if (current === seq) {
                results.value = [];
            }
        })
        .finally(() => {
            if (current === seq) {
                loading.value = false;
            }
        });
}

function attach(tag) {
    if (busy.value) {
        return;
    }

    busy.value = true;

    window.axios
        .post(props.attachEndpoint, { tag_id: tag.id })
        .then(() => {
            localTags.value.push({ id: tag.id, name: tag.name, color: tag.color });
            query.value = '';
            results.value = [];
            emitFlash('success', props.labels.attached);
        })
        .catch((error) => emitFlash('error', error.response?.data?.message || error.message))
        .finally(() => {
            busy.value = false;
        });
}

function createAndAttach() {
    const name = query.value.trim();

    if (!name || busy.value) {
        return;
    }

    busy.value = true;

    const color = palette[Math.floor(Math.random() * palette.length)];

    window.axios
        .post(props.routes.store, { name, color })
        .then((response) => {
            const tag = response.data?.data ?? response.data;

            return window.axios.post(props.attachEndpoint, { tag_id: tag.id }).then(() => {
                localTags.value.push({ id: tag.id, name: tag.name, color: tag.color });
                query.value = '';
                results.value = [];
                emitFlash('success', props.labels.attached);
            });
        })
        .catch((error) => emitFlash('error', error.response?.data?.message || error.message))
        .finally(() => {
            busy.value = false;
        });
}

function detach(tag) {
    const run = () => {
        window.axios
            .delete(props.detachEndpoint, { data: { tag_id: tag.id } })
            .then(() => {
                localTags.value = localTags.value.filter((item) => item.id !== tag.id);
                emitFlash('success', props.labels.detached);
            })
            .catch((error) => emitFlash('error', error.response?.data?.message || error.message));
    };

    if (window.emitter?.emit) {
        confirmOpen.value = true;
        window.emitter.emit('open-confirm-modal', {
            agree: () => {
                confirmOpen.value = false;
                run();
            },
            disagree: () => {
                confirmOpen.value = false;
            },
        });
    } else {
        run();
    }
}
</script>

<template>
    <div class="t-tag-manager" @keydown.escape="onPopupEscape">
        <span v-if="!localTags.length && !open" class="t-record-person__meta">{{ labels.empty }}</span>

        <span
            v-for="tag in localTags"
            :key="tag.id"
            class="t-tag-chip"
            :style="{ backgroundColor: colorFor(tag), color: contrastText(colorFor(tag)) }"
        >
            {{ tag.name }}
            <button
                type="button"
                class="t-tag-chip__remove"
                :aria-label="labels.detach + ' ' + tag.name"
                :title="labels.detach"
                @click="detach(tag)"
            >
                <UiGlyph name="close" :size="12" />
            </button>
        </span>

        <button
            ref="toggleButton"
            type="button"
            class="t-tag-manager__toggle"
            :aria-label="labels.settings"
            :title="labels.settings"
            aria-haspopup="dialog"
            :aria-expanded="open ? 'true' : 'false'"
            :aria-controls="popoverId"
            @click="open = !open"
        >
            <UiGlyph name="tag" :size="14" />
        </button>

        <div v-if="open" :id="popoverId" class="t-board-popover t-board-popover--start" role="dialog" :aria-label="labels.settings">
            <input
                type="search"
                class="t-input"
                :value="query"
                :placeholder="labels.placeholder"
                :aria-label="labels.placeholder"
                autocomplete="off"
                @input="search($event.target.value)"
            />

            <div v-if="query.trim().length > 1" class="t-toolbar-popover__options">
                <button
                    v-for="tag in results"
                    :key="tag.id"
                    type="button"
                    class="t-filter-option"
                    @click="attach(tag)"
                >
                    {{ tag.name }}
                </button>

                <span v-if="loading" class="t-toolbar-popover__label">{{ labels.loading }}</span>

                <button
                    v-if="!loading && permissions.create && query.trim()"
                    type="button"
                    class="t-filter-option"
                    @click="createAndAttach"
                >
                    {{ labels.addNew }} "{{ query.trim() }}"
                </button>

                <span v-if="!loading && !results.length" class="t-toolbar-popover__label">{{ labels.noResults }}</span>
            </div>
        </div>
    </div>
</template>
