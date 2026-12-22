<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import ActivityItem from './ActivityItem.vue';
import UiTabs from './UiTabs.vue';
import UiSpinner from './UiSpinner.vue';
import UiEmptyState from './UiEmptyState.vue';

const props = defineProps({
    endpoint: { type: String, required: true },
    emailDetachEndpoint: { type: String, default: '' },
    activeType: { type: String, default: 'all' },
    types: { type: Array, default: () => [] },
    extraTypes: { type: Array, default: () => [] },
    labels: { type: Object, default: () => ({}) },
    markers: { type: Object, default: () => ({}) },
    routes: { type: Object, default: () => ({}) },
    downloadUrls: { type: Object, default: () => ({}) },
    locale: { type: String, default: 'en' },
    timezone: { type: String, default: '' },
    csrf: { type: String, default: '' },
    initialTab: { type: String, default: '' },
    empty: { type: Object, default: () => ({}) },
    permissions: { type: Object, default: () => ({}) },
});

const selectedType = ref(props.initialTab || props.activeType || 'all');
const activities = ref([]);
const loading = ref(true);
const loadingMore = ref(false);
const page = ref(1);
const lastPage = ref(1);
const pending = ref({});
const sentinel = ref(null);

let observer = null;

const allTabs = computed(() => [
    ...props.types,
    ...props.extraTypes.map((type) => ({ name: type.name, label: type.label })),
]);

const isExtra = computed(() => props.extraTypes.some((type) => type.name === selectedType.value));

const activeEmpty = computed(() => props.empty[selectedType.value] || props.empty.all || {
    title: props.labels.emptyTitle || '',
    description: props.labels.emptyDescription || '',
});

function headers(json = false) {
    const result = {
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        'X-CSRF-TOKEN': props.csrf,
    };

    if (json) {
        result['Content-Type'] = 'application/json';
    }

    return result;
}

async function fetchPage() {
    const url = new URL(props.endpoint, window.location.origin);

    url.searchParams.set('type', selectedType.value);
    url.searchParams.set('page', String(page.value));

    const response = await fetch(url.toString(), { headers: headers(), credentials: 'same-origin' });

    if (! response.ok) {
        throw new Error(`Request failed (${response.status})`);
    }

    const payload = await response.json();
    const data = payload.data || [];

    activities.value = page.value === 1 ? data : [...activities.value, ...data];
    lastPage.value = payload.meta?.last_page ?? 1;
}

function reload() {
    loading.value = true;
    page.value = 1;
    activities.value = [];

    fetchPage()
        .then(() => nextTick(observeSentinel))
        .catch(() => {})
        .finally(() => {
            loading.value = false;
        });
}

function loadMore() {
    if (loadingMore.value || page.value >= lastPage.value || isExtra.value) {
        return;
    }

    loadingMore.value = true;
    page.value += 1;

    fetchPage()
        .catch(() => {})
        .finally(() => {
            loadingMore.value = false;
            nextTick(observeSentinel);
        });
}

function observeSentinel() {
    observer?.disconnect();

    if (! sentinel.value || isExtra.value) {
        return;
    }

    observer = new IntersectionObserver((entries) => {
        if (entries[0].isIntersecting) {
            loadMore();
        }
    }, { rootMargin: '200px' });

    observer.observe(sentinel.value);
}

function syncExtraPanels() {
    const root = document.querySelector('[data-activity-timeline]');

    root?.querySelectorAll('[data-activity-panel]').forEach((panel) => {
        if (panel.dataset.activityPanel === selectedType.value) {
            panel.removeAttribute('hidden');
        } else {
            panel.setAttribute('hidden', '');
        }
    });
}

function onTabChange(name) {
    selectedType.value = name;

    const url = new URL(window.location);

    url.searchParams.set('tab', name);
    window.history.replaceState({}, '', url.toString());

    syncExtraPanels();

    if (! props.extraTypes.some((type) => type.name === name)) {
        reload();
    }
}

watch(selectedType, syncExtraPanels);

function flash(type, message) {
    window.emitter?.emit('add-flash', { type, message });
}

function confirmAction(agree) {
    if (window.emitter) {
        window.emitter.emit('open-confirm-modal', { agree });
    } else if (window.confirm(props.labels.confirm || 'Confirm?')) {
        agree();
    }
}

function markAsDone(activity) {
    confirmAction(async () => {
        pending.value = { ...pending.value, [activity.id]: true };

        try {
            const response = await fetch(`${props.routes.update}/${activity.id}`, {
                method: 'POST',
                headers: headers(true),
                credentials: 'same-origin',
                body: JSON.stringify({ _method: 'PUT', is_done: 1 }),
            });

            const payload = await response.json().catch(() => ({}));

            if (! response.ok) {
                throw payload;
            }

            activity.is_done = 1;
            flash('success', payload.message);
        } catch (error) {
            flash('error', error?.message);
        } finally {
            const next = { ...pending.value };

            delete next[activity.id];
            pending.value = next;
        }
    });
}

function remove(activity) {
    confirmAction(async () => {
        pending.value = { ...pending.value, [activity.id]: true };

        try {
            const response = await fetch(`${props.routes.delete}/${activity.id}`, {
                method: 'POST',
                headers: headers(true),
                credentials: 'same-origin',
                body: JSON.stringify({ _method: 'DELETE' }),
            });

            const payload = await response.json().catch(() => ({}));

            if (! response.ok) {
                throw payload;
            }

            activities.value = activities.value.filter((item) => item.id !== activity.id);
            flash('success', payload.message);
        } catch (error) {
            flash('error', error?.message);
        } finally {
            const next = { ...pending.value };

            delete next[activity.id];
            pending.value = next;
        }
    });
}

function unlinkEmail(activity) {
    confirmAction(async () => {
        const emailId = activity.parent_id ?? activity.id;

        try {
            const response = await fetch(props.emailDetachEndpoint, {
                method: 'POST',
                headers: headers(true),
                credentials: 'same-origin',
                body: JSON.stringify({ _method: 'DELETE', email_id: emailId }),
            });

            const payload = await response.json().catch(() => ({}));

            if (! response.ok) {
                throw payload;
            }

            activities.value = activities.value.filter((item) => item.parent_id != emailId && item.id != emailId);
            flash('success', payload.message);
        } catch (error) {
            flash('error', error?.message);
        }
    });
}

function edit(activity) {
    if (props.routes.edit) {
        window.location.href = `${props.routes.edit}/${activity.id}`;
    }
}

function view(activity) {
    if (props.routes.view) {
        window.location.href = `${props.routes.view}/${activity.parent_id ?? activity.id}`;
    }
}

onMounted(() => {
    syncExtraPanels();
    reload();

    window.emitter?.on('on-activity-added', (activity) => {
        activities.value = [activity, ...activities.value];
    });
});

onBeforeUnmount(() => observer?.disconnect());
</script>

<template>
    <div class="v-activities t-timeline" data-testid="activity.timeline">
        <div class="t-timeline__head">
            <span v-html="markers.contentBefore"></span>
            <span v-html="markers.typesBefore"></span>

            <UiTabs
                :tabs="allTabs"
                :model-value="selectedType"
                :label="labels.tabs || 'Activities'"
                @update:model-value="onTabChange"
            />

            <span v-html="markers.typesAfter"></span>
        </div>

        <div v-show="! isExtra" class="t-timeline__panel">
            <div v-if="loading" class="t-timeline__loading" role="status">
                <UiSpinner :label="labels.loading || 'Loading'" />
            </div>

            <template v-else>
                <span v-html="markers.listBefore"></span>

                <div v-if="! activities.length" class="t-timeline__empty">
                    <UiEmptyState
                        :icon="'activity'"
                        :title="activeEmpty.title || ''"
                        :description="activeEmpty.description || ''"
                    />
                </div>

                <div v-else class="t-timeline__list">
                    <ActivityItem
                        v-for="(activity, index) in activities"
                        :key="activity.id"
                        :activity="activity"
                        :labels="labels"
                        :markers="markers"
                        :locale="locale"
                        :timezone="timezone"
                        :pending="Boolean(pending[activity.id])"
                        :striped="index % 2 !== 0"
                        :download-urls="downloadUrls"
                        :permissions="permissions"
                        @done="markAsDone"
                        @edit="edit"
                        @remove="remove"
                        @view="view"
                        @unlink="unlinkEmail"
                    />
                </div>

                <div ref="sentinel" class="t-timeline__sentinel" aria-hidden="true"></div>

                <div v-if="loadingMore" class="t-timeline__loading">
                    <UiSpinner :label="labels.loading || 'Loading'" />
                </div>

                <span v-html="markers.listAfter"></span>
            </template>
        </div>

        <span v-html="markers.contentAfter"></span>
    </div>
</template>
