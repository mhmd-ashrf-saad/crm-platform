<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import MailRow from './MailRow.vue';
import MailComposer from './MailComposer.vue';
import UiCheckbox from './UiCheckbox.vue';
import UiIcon from './UiIcon.vue';
import UiButton from './UiButton.vue';
import UiSpinner from './UiSpinner.vue';
import UiEmptyState from './UiEmptyState.vue';

const props = defineProps({
    src: { type: String, required: true },
    route: { type: String, default: 'inbox' },
    csrf: { type: String, default: '' },
    locale: { type: String, default: 'en' },
    dir: { type: String, default: 'ltr' },
    labels: { type: Object, default: () => ({}) },
    urls: { type: Object, default: () => ({}) },
    uploadUrl: { type: String, default: '' },
    markers: { type: Object, default: () => ({}) },
    openModalOnLoad: { type: Boolean, default: false },
});

const rows = ref([]);
const meta = ref({ current_page: 1, last_page: 1, per_page: 10, total: 0, from: 0, to: 0 });
const selected = ref([]);
const loading = ref(true);
const error = ref('');
const search = ref('');
const sort = ref({ column: 'created_at', order: 'desc' });
const perPage = ref(10);
const massActions = ref([]);
const composeOpen = ref(false);
const draft = ref({});
const busy = ref(false);

let requestToken = 0;

const allSelected = computed(() => rows.value.length > 0 && rows.value.every((row) => selected.value.includes(row.id)));

const someSelected = computed(() => selected.value.length > 0 && ! allSelected.value);

function params() {
    const query = new URLSearchParams();

    query.append('pagination[page]', String(meta.value.current_page || 1));
    query.append('pagination[per_page]', String(perPage.value));

    if (sort.value.column) {
        query.append('sort[column]', sort.value.column);
        query.append('sort[order]', sort.value.order);
    }

    if (search.value.trim()) {
        query.append('filters[all][0]', search.value.trim());
    }

    return query.toString();
}

async function load() {
    requestToken += 1;
    const token = requestToken;

    loading.value = true;
    error.value = '';

    try {
        const url = `${props.src}${props.src.includes('?') ? '&' : '?'}${params()}`;
        const response = await fetch(url, {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
        });

        if (! response.ok) {
            throw new Error(`Request failed (${response.status})`);
        }

        const json = await response.json();

        if (token !== requestToken) {
            return;
        }

        rows.value = json.records || [];
        meta.value = json.meta || meta.value;
        massActions.value = json.mass_actions || json.massActions || [];
        selected.value = selected.value.filter((id) => rows.value.some((row) => row.id === id));
    } catch (e) {
        error.value = e?.message || 'Failed to load';
    } finally {
        loading.value = false;
    }
}

function runSearch() {
    meta.value.current_page = 1;
    load();
}

function changePage(page) {
    if (page < 1 || page > (meta.value.last_page || 1)) {
        return;
    }

    meta.value.current_page = page;
    load();
}

function changePerPage(event) {
    perPage.value = Number(event.target.value) || 10;
    meta.value.current_page = 1;
    load();
}

function toggleSort() {
    sort.value = {
        column: sort.value.column === 'created_at' ? 'created_at' : 'created_at',
        order: sort.value.order === 'desc' ? 'asc' : 'desc',
    };
    load();
}

function toggleRow(record) {
    if (selected.value.includes(record.id)) {
        selected.value = selected.value.filter((id) => id !== record.id);
    } else {
        selected.value = [...selected.value, record.id];
    }
}

function toggleAll() {
    selected.value = allSelected.value ? [] : rows.value.map((row) => row.id);
}

async function openRow(action) {
    if (! action?.url) {
        return;
    }

    if (action.index === 'edit') {
        draft.value = {};

        try {
            const response = await fetch(action.url, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
            });

            const json = await response.json();
            const data = json.data || {};

            draft.value = {
                id: data.id,
                reply_to: data.reply_to || [],
                cc: data.cc || [],
                bcc: data.bcc || [],
                subject: data.subject || '',
                reply: data.reply || '',
            };
            composeOpen.value = true;
        } catch (e) {
            window.location.href = action.url;
        }

        return;
    }

    window.location.href = action.url;
}

function flash(type, message) {
    if (message) {
        window.emitter?.emit('add-flash', { type, message });
    }
}

function confirmAction(agree) {
    if (window.emitter) {
        window.emitter.emit('open-confirm-modal', { agree });
    } else if (window.confirm(props.labels.confirm || 'Confirm?')) {
        agree();
    }
}

function performMassAction(action, option = null) {
    if (! selected.value.length) {
        return;
    }

    confirmAction(async () => {
        busy.value = true;

        const body = new FormData();

        selected.value.forEach((id, index) => body.append(`indices[${index}]`, String(id)));

        if (option) {
            body.append('value', option.value);
        }

        if (props.route === 'trash') {
            body.append('folders[0]', 'inbox');
        }

        try {
            const response = await fetch(action.url, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': props.csrf,
                },
                credentials: 'same-origin',
                body,
            });

            const json = await response.json().catch(() => ({}));

            if (! response.ok) {
                throw json;
            }

            flash('success', json.message);
            selected.value = [];
            load();
        } catch (e) {
            flash('error', e?.message);
        } finally {
            busy.value = false;
        }
    });
}

function openCompose() {
    draft.value = {};
    composeOpen.value = true;
}

function onSaved(payload) {
    flash('success', payload?.message);
    selected.value = [];
    load();
}

function onError(payload) {
    if (payload?.message) {
        flash('error', payload.message);
    }
}

function onDocumentClick(event) {
    if (event.target.closest?.('[data-mail-compose]')) {
        event.preventDefault();
        openCompose();
    }
}

const massItems = computed(() => massActions.value.map((action, index) => ({
    key: action.title,
    label: action.title,
    icon: action.icon === 'icon-delete' ? 'trash' : 'archive',
    danger: index === massActions.value.length - 1 && props.route === 'trash',
    action,
})));

onMounted(() => {
    load();
    document.addEventListener('click', onDocumentClick);

    if (props.openModalOnLoad) {
        openCompose();
    }
});

onBeforeUnmount(() => document.removeEventListener('click', onDocumentClick));
</script>

<template>
    <section class="t-mail-list" data-testid="mail.list" :dir="dir" :lang="locale" :aria-label="labels.title || 'Mail'">
        <span v-html="markers.datagridBefore"></span>

        <header class="t-mail-list__toolbar" data-testid="mail.toolbar">
            <label class="t-mail-list__search" data-testid="mail.search-box">
                <UiIcon name="search" :size="14" :stroke-width="2" />

                <input
                    v-model="search"
                    type="text"
                    name="search"
                    data-testid="mail.search"
                    class="t-mail-list__search-input"
                    :aria-label="labels.search || 'Search'"
                    :placeholder="labels.search || 'Search'"
                    autocomplete="off"
                    @keydown.enter.prevent="runSearch"
                >
            </label>

            <UiButton variant="secondary" size="sm" @click="runSearch">{{ labels.search || 'Search' }}</UiButton>

            <UiButton variant="secondary" size="sm" @click="toggleSort">
                <UiIcon :name="sort.order === 'asc' ? 'arrow-up' : 'arrow-down'" :size="14" :stroke-width="2" />
                <span>{{ labels.date || 'Date' }}</span>
            </UiButton>

            <span class="t-mail-list__spacer"></span>

            <label class="t-mail-list__perpage">
                <span>{{ labels.perPage || 'Per page' }}</span>
                <select :value="perPage" :aria-label="labels.perPage || 'Per page'" @change="changePerPage">
                    <option v-for="size in [10, 20, 50, 100]" :key="size" :value="size">{{ size }}</option>
                </select>
            </label>

            <UiButton variant="secondary" size="sm" :disabled="loading" @click="load">
                <UiIcon name="refresh" :size="14" :stroke-width="2" />
                <span>{{ labels.refresh || 'Refresh' }}</span>
            </UiButton>
        </header>

        <div v-if="selected.length" class="t-mail-list__massbar" data-testid="mail.massbar">
            <span class="t-mail-list__mass-count" data-testid="mail.mass-count">{{ (labels.selected || ':total selected').replace(':total', String(selected.length)) }}</span>

            <button
                v-for="item in massItems"
                :key="item.key"
                type="button"
                class="t-btn t-btn--sm"
                :data-testid="item.icon === 'trash' ? 'mail.mass-action.delete' : 'mail.mass-action'"
                :data-action="item.key"
                :class="item.danger ? 't-btn--danger' : 't-btn--secondary'"
                :disabled="busy"
                @click="performMassAction(item.action)"
            >
                {{ item.label }}
            </button>

            <button type="button" class="t-icon-btn t-icon-btn--sm" :aria-label="labels.clearSelection || 'Clear selection'" @click="selected = []">
                <UiIcon name="close" :size="14" :stroke-width="2" />
            </button>
        </div>

        <div v-if="error" class="t-mail-list__error" role="alert">{{ error }}</div>

        <div class="t-mail-list__grid" data-testid="mail.grid" role="grid" :aria-rowcount="meta.total || 0">
            <div class="t-mail-list__head" role="row">
                <div class="t-mail-list__check" data-testid="mail.head-checkbox" role="columnheader">
                    <UiCheckbox
                        :model-value="allSelected"
                        :indeterminate="someSelected"
                        :label="labels.selectAll || 'Select all records'"
                        class="icon-checkbox-outline"
                        @update:model-value="toggleAll"
                    />
                </div>

                <div class="t-mail-list__col" role="columnheader">{{ labels.from || 'From' }}</div>
                <div class="t-mail-list__col t-mail-list__col--grow" role="columnheader">{{ labels.subject || 'Subject' }}</div>
                <div class="t-mail-list__col" role="columnheader">{{ labels.date || 'Date' }}</div>
            </div>

            <div v-if="loading && ! rows.length" class="t-mail-list__state">
                <UiSpinner :label="labels.loading || 'Loading'" />
            </div>

            <div v-else-if="! rows.length" class="t-mail-list__state" data-testid="mail.empty">
                <UiEmptyState
                    icon="mail"
                    :title="labels.emptyTitle || 'No Records Available.'"
                    :description="labels.emptyDescription || ''"
                />
            </div>

            <template v-else>
                <MailRow
                    v-for="record in rows"
                    :key="record.id"
                    :record="record"
                    :selected="selected.includes(record.id)"
                    :labels="{ ...labels, title: labels.composeTitle || labels.title }"
                    @toggle="toggleRow"
                    @open="openRow"
                />
            </template>
        </div>

        <footer class="t-mail-list__pagination" data-testid="mail.pagination">
            <span class="t-mail-list__page-label">
                <bdi>{{ meta.from || 0 }}–{{ meta.to || 0 }}</bdi> / <bdi>{{ meta.total || 0 }}</bdi>
            </span>

            <div class="t-mail-list__pages">
                <button type="button" class="t-icon-btn t-icon-btn--sm" :disabled="(meta.current_page || 1) <= 1" :aria-label="labels.previousPage || 'Previous'" @click="changePage((meta.current_page || 1) - 1)">
                    <UiIcon name="chevron-left" :size="14" :stroke-width="2" directional />
                </button>

                <span class="t-mail-list__page-number"><bdi>{{ meta.current_page || 1 }}</bdi> / <bdi>{{ meta.last_page || 1 }}</bdi></span>

                <button type="button" class="t-icon-btn t-icon-btn--sm" :disabled="(meta.current_page || 1) >= (meta.last_page || 1)" :aria-label="labels.nextPage || 'Next'" @click="changePage((meta.current_page || 1) + 1)">
                    <UiIcon name="chevron-right" :size="14" :stroke-width="2" directional />
                </button>
            </div>
        </footer>

        <span v-html="markers.datagridAfter"></span>

        <span v-html="markers.formBefore"></span>

        <MailComposer
            v-model="composeOpen"
            mode="create"
            :draft="draft"
            :labels="{ ...labels, title: labels.composeTitle || labels.title }"
            :urls="urls"
            :csrf="csrf"
            :upload-url="uploadUrl"
            @saved="onSaved"
            @error="onError"
        />

        <span v-html="markers.formAfter"></span>
    </section>
</template>
