<script setup>
import { computed } from 'vue';
import UiIcon from './UiIcon.vue';
import UiDropdown from './UiDropdown.vue';

const props = defineProps({
    activity: { type: Object, required: true },
    labels: { type: Object, default: () => ({}) },
    markers: { type: Object, default: () => ({}) },
    locale: { type: String, default: 'en' },
    timezone: { type: String, default: '' },
    pending: { type: Boolean, default: false },
    striped: { type: Boolean, default: false },
    downloadUrls: { type: Object, default: () => ({}) },
    permissions: { type: Object, default: () => ({}) },
});

const emit = defineEmits(['done', 'edit', 'remove', 'view', 'unlink']);

const TYPE_ICONS = {
    email: 'mail',
    note: 'file',
    call: 'phone',
    meeting: 'users',
    lunch: 'clock',
    file: 'paperclip',
    system: 'activity',
};

const icon = computed(() => TYPE_ICONS[props.activity.type] || 'activity');

const EDITABLE_TYPES = ['call', 'meeting', 'lunch'];

const canEdit = computed(() => props.permissions.edit !== false && EDITABLE_TYPES.includes(props.activity.type));
const canDelete = computed(() => props.permissions.delete !== false);
const canViewMail = computed(() => props.permissions.mailView !== false);
const canUnlink = computed(() => Boolean(props.activity.parent_id && props.labels.unlink));

const additional = computed(() => {
    const value = props.activity.additional;

    if (! value) {
        return {};
    }

    return typeof value === 'string' ? JSON.parse(value) : value;
});

function formatDate(value) {
    if (! value) {
        return '';
    }

    const date = new Date(value);

    if (Number.isNaN(date.getTime())) {
        return '';
    }

    try {
        return new Intl.DateTimeFormat(props.locale === 'ar' ? 'ar-EG-u-nu-latn' : 'en-GB', {
            timeZone: props.timezone || undefined,
            day: 'numeric',
            month: 'long',
            year: 'numeric',
            hour: 'numeric',
            minute: '2-digit',
        }).format(date);
    } catch (error) {
        return date.toISOString();
    }
}

function participantName(participant) {
    return participant.user?.name || participant.person?.name || '';
}

function fileUrl(file) {
    const base = props.activity.type === 'email'
        ? props.downloadUrls.mail
        : props.downloadUrls.activity;

    return base ? `${base}/${file.id}` : '#';
}

const items = computed(() => {
    const list = [];

    if (canEdit.value && ! Number(props.activity.is_done)) {
        list.push({ key: 'done', label: props.labels.markAsDone, icon: 'check' });
    }

    if (canEdit.value) {
        list.push({ key: 'edit', label: props.labels.edit, icon: 'edit' });
    }

    if (canDelete.value) {
        list.push({ key: 'remove', label: props.labels.delete, icon: 'trash', danger: true });
    }

    if (props.activity.type === 'email' && canViewMail.value) {
        list.push({ key: 'view', label: props.labels.view, icon: 'eye' });
    }

    if (canUnlink.value) {
        list.push({ key: 'unlink', label: props.labels.unlink, icon: 'unlink' });
    }

    return list;
});

function onSelect(item) {
    emit(item.key, props.activity);
}
</script>

<template>
    <article class="t-timeline__item" data-testid="timeline.item">
        <span v-html="markers.itemBefore"></span>

        <div class="t-timeline__icon">
            <span v-html="markers.iconBefore"></span>
            <UiIcon :name="icon" :size="16" :stroke-width="1.8" />
            <span v-html="markers.iconAfter"></span>
        </div>

        <div class="t-timeline__details" :class="{ 't-timeline__details--alt': striped }">
            <span v-html="markers.detailsBefore"></span>

            <div class="t-timeline__main">
                <div class="t-timeline__head">
                    <span v-html="markers.titleBefore"></span>

                    <h3 v-if="activity.title" class="t-timeline__title">
                        {{ activity.title }}
                        <span v-if="activity.type === 'system' && additional.old !== undefined" class="t-timeline__change">
                            <span>:</span>
                            <span class="t-timeline__change-value">{{ additional.old?.label ? String(additional.old.label).replaceAll('<br>', ' ') : labels.empty }}</span>
                            <UiIcon name="arrow-up" :size="14" :stroke-width="1.8" class="t-timeline__change-arrow" />
                            <span class="t-timeline__change-value">{{ additional.new?.label ? String(additional.new.label).replaceAll('<br>', ' ') : labels.empty }}</span>
                        </span>
                    </h3>

                    <span v-html="markers.titleAfter"></span>
                </div>

                <template v-if="activity.type === 'email'">
                    <p v-if="additional.from" class="t-timeline__meta">
                        <span class="t-timeline__meta-label">{{ labels.from }}</span>
                        <bdi dir="ltr">{{ additional.from }}</bdi>
                    </p>
                    <p v-if="additional.to?.length" class="t-timeline__meta">
                        <span class="t-timeline__meta-label">{{ labels.to }}</span>
                        <bdi dir="ltr">{{ [].concat(additional.to).join(', ') }}</bdi>
                    </p>
                    <p v-if="additional.cc?.length" class="t-timeline__meta">
                        <span class="t-timeline__meta-label">{{ labels.cc }}</span>
                        <bdi dir="ltr">{{ [].concat(additional.cc).join(', ') }}</bdi>
                    </p>
                    <p v-if="additional.bcc?.length" class="t-timeline__meta">
                        <span class="t-timeline__meta-label">{{ labels.bcc }}</span>
                        <bdi dir="ltr">{{ [].concat(additional.bcc).join(', ') }}</bdi>
                    </p>
                </template>

                <template v-else>
                    <p v-if="activity.schedule_from" class="t-timeline__meta">
                        <span class="t-timeline__meta-label">{{ labels.scheduledOn }}</span>
                        <bdi>{{ formatDate(activity.schedule_from) }} - {{ formatDate(activity.schedule_to) }}</bdi>
                    </p>

                    <p v-if="activity.participants?.length" class="t-timeline__meta">
                        <span class="t-timeline__meta-label">{{ labels.participants }}</span>
                        <span>{{ activity.participants.map(participantName).filter(Boolean).join(', ') }}</span>
                    </p>

                    <p v-if="activity.location" class="t-timeline__meta">
                        <span class="t-timeline__meta-label">{{ labels.location }}</span>
                        <span>{{ activity.location }}</span>
                    </p>
                </template>


                <div v-if="activity.comment" class="t-timeline__description">
                    <span v-html="markers.descriptionBefore"></span>
                    <p class="t-timeline__text">{{ activity.comment }}</p>
                    <span v-html="markers.descriptionAfter"></span>
                </div>

                <div v-if="activity.files?.length" class="t-timeline__files">
                    <span v-html="markers.attachmentsBefore"></span>
                    <a
                        v-for="file in activity.files"
                        :key="file.id"
                        class="t-timeline__file"
                        :href="fileUrl(file)"
                        target="_blank"
                        rel="noopener"
                    >
                        <UiIcon name="paperclip" :size="14" :stroke-width="1.8" />
                        <span>{{ file.name }}</span>
                    </a>
                    <span v-html="markers.attachmentsAfter"></span>
                </div>

                <div class="t-timeline__foot">
                    <span v-html="markers.timeBefore"></span>
                    <span class="t-timeline__by">
                        <bdi>{{ formatDate(activity.created_at) }}</bdi>
                        <template v-if="activity.user?.name">, {{ labels.byUser?.replace(':user', activity.user.name) }}</template>
                        <template v-else-if="labels.bySystem">, {{ labels.bySystem }}</template>
                    </span>
                    <span v-html="markers.timeAfter"></span>
                </div>
            </div>

            <div class="t-timeline__actions">
                <span v-html="markers.moreBefore"></span>
                <span v-html="markers.toggleBefore"></span>
                <UiDropdown
                    :items="items"
                    :label="labels.more || 'More'"
                    :disabled="pending"
                    :toggle-class="'t-icon-btn t-icon-btn--sm'"
                    @select="onSelect"
                />
                <span v-html="markers.toggleAfter"></span>
                <span v-html="markers.menuBefore"></span>
                <span v-html="markers.menuAfter"></span>
                <span v-html="markers.moreAfter"></span>
            </div>

            <span v-html="markers.detailsAfter"></span>
        </div>

        <span v-html="markers.itemAfter"></span>
    </article>
</template>
