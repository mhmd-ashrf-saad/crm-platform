<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import RecordTimeline from '../components/RecordTimeline.vue';
import UiGlyph from '../components/UiGlyph.vue';

const props = defineProps({
    endpoint: { type: String, required: true },
    emailDetachEndpoint: { type: String, default: '' },
    activeType: { type: String, default: 'all' },
    types: { type: Array, default: () => [] },
    extraTypes: { type: Array, default: () => [] },
    labels: { type: Object, default: () => ({}) },
    empty: { type: Object, default: () => ({}) },
    permissions: { type: Object, default: () => ({}) },
    routes: { type: Object, default: () => ({}) },
    timezone: { type: String, default: '' },
});

const selectedType = ref(props.activeType);
const activities = ref([]);
const isLoading = ref(true);
const isLoadingMore = ref(false);
const page = ref(1);
const lastPage = ref(1);
const updatingId = ref(null);
const root = ref(null);

const isExtra = computed(() => props.extraTypes.some((type) => type.name === selectedType.value));

const activeEmpty = computed(() => props.empty[selectedType.value] || props.empty.all || { title: '', description: '' });

function applyWrapperAttribute() {
    const wrapper = root.value?.closest('.t-record-activities');

    if (!wrapper) {
        return;
    }

    wrapper.setAttribute('data-timeline-active', selectedType.value);

    wrapper.querySelectorAll('[data-timeline-panel]').forEach((panel) => {
        panel.hidden = panel.getAttribute('data-timeline-panel') !== selectedType.value;
    });
}

function formatDate(value) {
    if (!value) {
        return '';
    }

    const date = new Date(value);

    if (Number.isNaN(date.getTime())) {
        return '';
    }

    const locale = document.documentElement.getAttribute('lang') || 'en';

    return new Intl.DateTimeFormat(locale.replace('_', '-') + '-u-nu-latn', {
        timeZone: props.timezone || undefined,
        day: 'numeric',
        month: 'short',
        year: 'numeric',
        hour: 'numeric',
        minute: '2-digit',
    }).format(date);
}

function fetchPage() {
    return window.axios
        .get(props.endpoint, { params: { type: selectedType.value, page: page.value } })
        .then((response) => {
            const rows = response.data?.data ?? [];

            activities.value = page.value === 1 ? rows : activities.value.concat(rows);
            lastPage.value = response.data?.meta?.last_page ?? response.data?.last_page ?? 1;
        })
        .catch((error) => {
            emitFlash('error', error.response?.data?.message || error.message);
        });
}

function get() {
    isLoading.value = true;
    page.value = 1;
    activities.value = [];

    fetchPage().finally(() => {
        isLoading.value = false;
    });
}

function loadMore() {
    if (isLoadingMore.value || page.value >= lastPage.value) {
        return;
    }

    isLoadingMore.value = true;
    page.value += 1;

    fetchPage().finally(() => {
        isLoadingMore.value = false;
    });
}

function emitFlash(type, message) {
    window.emitter?.emit('add-flash', { type, message });
}

function onTabChange(name) {
    selectedType.value = name;
    applyWrapperAttribute();

    try {
        const url = new URL(window.location.href);

        url.searchParams.set('tab', name);
        window.history.replaceState({}, '', url.toString());
    } catch (error) {
        // history may be unavailable in unusual embeds
    }

    if (!props.extraTypes.some((type) => type.name === name)) {
        get();
    }
}

function confirmThen(action) {
    const run = () => {
        window.emitter?.emit('open-confirm-modal', {
            agree: () => action(),
        });
    };

    if (window.emitter?.emit) {
        if (!window.__siConfirmHooked) {
            window.__siConfirmHooked = true;
        }

        run();
    } else {
        action();
    }
}

function markDone(activity) {
    confirmThen(() => {
        updatingId.value = activity.id;

        window.axios
            .put(props.routes.activityUpdate.replace('__ACTIVITY_ID__', String(activity.id)), { is_done: 1 })
            .then((response) => {
                activity.is_done = 1;
                emitFlash('success', response.data.message);
            })
            .catch((error) => emitFlash('error', error.response?.data?.message || error.message))
            .finally(() => {
                updatingId.value = null;
            });
    });
}

function remove(activity) {
    confirmThen(() => {
        updatingId.value = activity.id;

        window.axios
            .delete(props.routes.activityDelete.replace('__ACTIVITY_ID__', String(activity.id)))
            .then((response) => {
                activities.value = activities.value.filter((item) => item.id !== activity.id);
                emitFlash('success', response.data.message);
            })
            .catch((error) => emitFlash('error', error.response?.data?.message || error.message))
            .finally(() => {
                updatingId.value = null;
            });
    });
}

function unlinkEmail(activity) {
    confirmThen(() => {
        const emailId = activity.parent_id ?? activity.id;

        window.axios
            .delete(props.emailDetachEndpoint, { data: { email_id: emailId } })
            .then((response) => {
                activities.value = activities.value.filter(
                    (item) => item.parent_id !== emailId && item.id !== emailId
                );

                emitFlash('success', response.data.message);
            })
            .catch((error) => emitFlash('error', error.response?.data?.message || error.message));
    });
}

function onActivityAdded(activity) {
    if (activity && selectedType.value === 'all') {
        activities.value = [activity].concat(activities.value);
    }
}

onMounted(() => {
    applyWrapperAttribute();

    if (!isExtra.value) {
        get();
    } else {
        isLoading.value = false;
    }

    window.emitter?.on('on-activity-added', onActivityAdded);
    window.addEventListener('sijilna:lead-updated', get);
    window.addEventListener('sijilna:timeline-refresh', get);
});

onBeforeUnmount(() => {
    window.emitter?.off('on-activity-added', onActivityAdded);
    window.removeEventListener('sijilna:lead-updated', get);
    window.removeEventListener('sijilna:timeline-refresh', get);
});
</script>

<template>
    <div ref="root" class="t-timeline">
        <div class="t-timeline__tabs" role="tablist" :aria-label="labels.tabs || labels.title">
            <button
                v-for="type in types"
                :key="type.name"
                type="button"
                role="tab"
                class="t-timeline__tab"
                :aria-selected="selectedType === type.name ? 'true' : 'false'"
                @click="onTabChange(type.name)"
            >
                {{ type.label }}
            </button>
        </div>

        <div v-if="!isExtra" role="tabpanel">
            <div v-if="isLoading" class="t-timeline__list" aria-busy="true">
                <div v-for="row in 3" :key="row" class="t-timeline__item">
                    <div class="t-timeline__rail"><span class="t-skeleton" style="width: 36px; height: 36px; border-radius: 999px"></span></div>
                    <div class="t-timeline__body"><div class="t-skeleton" style="width: 70%; height: 16px"></div></div>
                </div>
            </div>

            <template v-else>
                <RecordTimeline
                    v-if="activities.length"
                    :activities="activities"
                    :labels="labels.timeline"
                    :format-date="formatDate"
                    :can-edit="permissions.edit"
                    :can-delete="permissions.delete"
                    :can-view-mail="permissions.mailView"
                    :attachment-url-template="routes.fileDownload"
                    :mail-attachment-url-template="routes.mailAttachmentDownload"
                    :activity-edit-url-template="routes.activityEdit"
                    :mail-view-url-template="routes.mailView"
                    @mark-done="markDone"
                    @delete="remove"
                    @unlink-email="unlinkEmail"
                />

                <div v-else class="t-timeline__empty">
                    <UiGlyph name="activity" :size="28" />
                    <p class="t-timeline__empty-title">{{ activeEmpty.title }}</p>
                    <p class="t-timeline__empty-text">{{ activeEmpty.description }}</p>
                </div>

                <div v-if="page < lastPage" class="t-record-board__load-more" style="padding-block: var(--t-spacing-4)">
                    <button
                        type="button"
                        class="t-btn t-btn--secondary t-btn--sm"
                        :disabled="isLoadingMore"
                        @click="loadMore"
                    >
                        {{ isLoadingMore ? labels.loading : labels.loadMore }}
                    </button>
                </div>
            </template>
        </div>
    </div>
</template>
