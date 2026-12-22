<script setup>
import UiGlyph from './UiGlyph.vue';

defineProps({
    activities: { type: Array, default: () => [] },
    labels: { type: Object, default: () => ({}) },
    formatDate: { type: Function, required: true },
    canEdit: { type: Boolean, default: false },
    canDelete: { type: Boolean, default: false },
    canViewMail: { type: Boolean, default: false },
    attachmentUrlTemplate: { type: String, default: '' },
    mailAttachmentUrlTemplate: { type: String, default: '' },
    activityEditUrlTemplate: { type: String, default: '' },
    mailViewUrlTemplate: { type: String, default: '' },
});
const emit = defineEmits(['mark-done', 'edit', 'delete', 'view-mail', 'unlink-email', 'open-actions']);

const ICONS = {
    email: 'mail',
    note: 'note',
    call: 'phone',
    meeting: 'activity',
    lunch: 'activity',
    file: 'file',
    system: 'clock',
};

function iconFor(type) {
    return ICONS[type] || 'activity';
}

function isDone(activity) {
    return Boolean(Number(activity.is_done));
}
</script>

<template>
    <div class="t-timeline__list" data-testid="timeline.list">
        <article
            v-for="activity in activities"
            :key="activity.id"
            class="t-timeline__item"
            data-testid="timeline.item"
        >
            <div class="t-timeline__rail" aria-hidden="true">
                <span class="t-timeline__icon" :class="`t-timeline__icon--${activity.type || 'default'}`">
                    <UiGlyph :name="iconFor(activity.type)" :size="16" />
                </span>
            </div>

            <div class="t-timeline__body">
                <div class="t-timeline__copy">
                    <h4 v-if="activity.title" class="t-timeline__title">
                        {{ activity.title }}
                        <template v-if="activity.type === 'system' && activity.additional">
                            :
                            <span>{{ String(activity.additional.old?.label || labels.empty || '').replaceAll('<br>', ' ') }}</span>
                            <span aria-hidden="true">→</span>
                            <span>{{ String(activity.additional.new?.label || labels.empty || '').replaceAll('<br>', ' ') }}</span>
                        </template>
                    </h4>

                    <template v-if="activity.type === 'email'">
                        <p v-if="activity.additional?.from" class="t-timeline__meta">
                            {{ labels.from }}: {{ activity.additional.from }}
                        </p>
                        <p v-if="activity.additional?.to?.length" class="t-timeline__meta">
                            {{ labels.to }}: {{ activity.additional.to.join(', ') }}
                        </p>
                        <p v-if="activity.additional?.cc?.length" class="t-timeline__meta">
                            {{ labels.cc }}: {{ activity.additional.cc.join(', ') }}
                        </p>
                        <p v-if="activity.additional?.bcc?.length" class="t-timeline__meta">
                            {{ labels.bcc }}: {{ activity.additional.bcc.join(', ') }}
                        </p>
                    </template>

                    <template v-else>
                        <p v-if="activity.schedule_from" class="t-timeline__meta">
                            {{ labels.scheduledOn }}:
                            <bdi>{{ formatDate(activity.schedule_from) }} - {{ formatDate(activity.schedule_to) }}</bdi>
                        </p>
                        <p v-if="activity.participants?.length" class="t-timeline__meta">
                            {{ labels.participants }}:
                            {{ activity.participants.map((participant) => participant.user?.name ?? participant.person?.name).join(', ') }}
                        </p>
                        <p v-if="activity.location" class="t-timeline__meta">
                            {{ labels.location }}: {{ activity.location }}
                        </p>
                    </template>

                    <p v-if="activity.comment" class="t-timeline__text">{{ activity.comment }}</p>

                    <div v-if="activity.files?.length" class="t-timeline__attachments">
                        <a
                            v-for="file in activity.files"
                            :key="file.id"
                            class="t-timeline__attachment"
                            :href="(activity.type === 'email' ? mailAttachmentUrlTemplate : attachmentUrlTemplate).replace('__FILE_ID__', String(file.id))"
                            target="_blank"
                            rel="noopener"
                        >
                            <UiGlyph name="attachment" :size="14" />
                            {{ file.name }}
                        </a>
                    </div>

                    <p class="t-timeline__meta">
                        <bdi>{{ formatDate(activity.created_at) }}</bdi>,
                        {{ (labels.byUser || '').replace('replace', (activity.user?.name ?? labels.system) || '') }}
                    </p>
                </div>

                <div v-if="activity.type !== 'system'" class="t-record-show__actions">
                    <button
                        v-if="canEdit && !isDone(activity) && ['call', 'meeting', 'lunch'].includes(activity.type)"
                        type="button"
                        class="t-icon-btn t-icon-btn--sm"
                        :aria-label="labels.markAsDone"
                        :title="labels.markAsDone"
                        @click="emit('mark-done', activity)"
                    >
                        <UiGlyph name="check" :size="14" />
                    </button>

                    <a
                        v-if="canEdit && ['call', 'meeting', 'lunch'].includes(activity.type) && activityEditUrlTemplate"
                        class="t-icon-btn t-icon-btn--sm"
                        :href="activityEditUrlTemplate.replace('__ACTIVITY_ID__', String(activity.id))"
                        target="_blank"
                        rel="noopener"
                        :aria-label="labels.edit"
                        :title="labels.edit"
                    >
                        <UiGlyph name="edit" :size="14" />
                    </a>

                    <a
                        v-if="activity.type === 'email' && canViewMail && mailViewUrlTemplate && activity.additional?.folders?.length"
                        class="t-icon-btn t-icon-btn--sm"
                        :href="mailViewUrlTemplate.replace('__FOLDER__', activity.additional.folders[0]).replace('__MAIL_ID__', String(activity.id))"
                        target="_blank"
                        rel="noopener"
                        :aria-label="labels.view"
                        :title="labels.view"
                    >
                        <UiGlyph name="eye" :size="14" />
                    </a>

                    <button
                        v-if="activity.type === 'email'"
                        type="button"
                        class="t-icon-btn t-icon-btn--sm"
                        :aria-label="labels.unlink"
                        :title="labels.unlink"
                        @click="emit('unlink-email', activity)"
                    >
                        <UiGlyph name="unlink" :size="14" />
                    </button>

                    <button
                        v-if="activity.type !== 'email' && canDelete"
                        type="button"
                        class="t-icon-btn t-icon-btn--sm"
                        :aria-label="labels.delete"
                        :title="labels.delete"
                        @click="emit('delete', activity)"
                    >
                        <UiGlyph name="trash" :size="14" />
                    </button>
                </div>
            </div>
        </article>
    </div>
</template>
