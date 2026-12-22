<script setup>
import { computed, ref } from 'vue';
import DOMPurify from 'dompurify';
import UiAvatar from './UiAvatar.vue';
import UiAttachmentList from './UiAttachmentList.vue';
import UiDropdown from './UiDropdown.vue';
import UiIcon from './UiIcon.vue';

const props = defineProps({
    item: { type: Object, required: true },
    labels: { type: Object, default: () => ({}) },
    urls: { type: Object, default: () => ({}) },
    markers: { type: Object, default: () => ({}) },
    isRoot: { type: Boolean, default: false },
});

const emit = defineEmits(['reply', 'delete']);

const showMore = ref(false);

const sender = computed(() => props.item.name || props.item.from || '');
const recipients = computed(() => [].concat(props.item.reply_to || []).filter(Boolean));
const cc = computed(() => [].concat(props.item.cc || []).filter(Boolean));
const bcc = computed(() => [].concat(props.item.bcc || []).filter(Boolean));

const safeBody = computed(() => DOMPurify.sanitize(props.item.reply || '', { ADD_ATTR: ['target'] }));

const timeAgo = computed(() => {
    if (props.item.time_ago) {
        return props.item.time_ago;
    }

    const date = new Date(props.item.created || props.item.created_at);

    if (Number.isNaN(date.getTime())) {
        return '';
    }

    return new Intl.DateTimeFormat(undefined, { dateStyle: 'medium', timeStyle: 'short' }).format(date);
});

const actions = computed(() => [
    { key: 'reply', label: props.labels.reply || 'Reply', icon: 'reply' },
    { key: 'reply-all', label: props.labels.replyAll || 'Reply All', icon: 'reply-all' },
    { key: 'forward', label: props.labels.forward || 'Forward', icon: 'forward' },
    { key: 'delete', label: props.labels.delete || 'Delete', icon: 'trash', danger: true },
]);

const attachments = computed(() => (props.item.attachments || []).map((attachment) => ({
    ...attachment,
    name: attachment.name || attachment.path,
})));

function onSelect(action) {
    if (action.key === 'delete') {
        emit('delete', props.item);

        return;
    }

    emit('reply', action.key, props.item);
}
</script>

<template>
    <article class="t-mail-thread__item" data-testid="mail.thread.item">
        <span v-html="markers.itemBefore"></span>

        <header class="t-mail-thread__head">
            <div class="t-mail-thread__sender">
                <span v-html="markers.avatarBefore"></span>
                <UiAvatar :name="sender" :size="32" />
                <span v-html="markers.avatarAfter"></span>

                <span v-html="markers.receiversBefore"></span>
                <div class="t-mail-thread__receivers">
                    <span class="t-mail-thread__from">{{ sender }}</span>

                    <div class="t-mail-thread__to">
                        <span>
                            {{ labels.to || 'To' }}:
                            <bdi dir="ltr">{{ recipients.join(', ') }}</bdi>
                        </span>

                        <button
                            v-if="cc.length || bcc.length"
                            type="button"
                            class="t-icon-btn t-icon-btn--sm"
                            :aria-label="labels.showMore || 'Show details'"
                            :aria-expanded="showMore ? 'true' : 'false'"
                            @click="showMore = ! showMore"
                        >
                            <UiIcon :name="showMore ? 'chevron-up' : 'chevron-down'" :size="12" :stroke-width="2" />
                        </button>
                    </div>

                    <div v-if="showMore" class="t-mail-thread__more">
                        <span v-if="cc.length">{{ labels.cc || 'Cc' }}: <bdi dir="ltr">{{ cc.join(', ') }}</bdi></span>
                        <span v-if="bcc.length">{{ labels.bcc || 'Bcc' }}: <bdi dir="ltr">{{ bcc.join(', ') }}</bdi></span>
                    </div>
                </div>
                <span v-html="markers.receiversAfter"></span>
            </div>

            <div class="t-mail-thread__time">
                <span v-html="markers.timeBefore"></span>
                <time class="t-mail-thread__ago" data-testid="mail.thread.time" :datetime="item.created || item.created_at">{{ timeAgo }}</time>
                <UiDropdown :items="actions" :label="labels.more || 'More'" @select="onSelect" />
                <span v-html="markers.timeAfter"></span>
            </div>
        </header>

        <span v-html="markers.bodyBefore"></span>
        <div class="t-mail-thread__body" data-testid="mail.thread.body" v-html="safeBody"></div>
        <span v-html="markers.bodyAfter"></span>

        <div v-if="attachments.length" class="t-mail-thread__attachments">
            <span v-html="markers.attachBefore"></span>
            <UiAttachmentList
                :attachments="attachments"
                :download-url="urls.attachmentDownload"
                :labels="labels"
            />
            <span v-html="markers.attachAfter"></span>
        </div>

        <span v-html="markers.replyBarBefore"></span>
        <footer class="t-mail-thread__bar" data-testid="mail.thread.bar">
            <button type="button" class="t-mail-thread__action" data-testid="mail.thread.reply" @click="emit('reply', 'reply', item)">
                <UiIcon name="reply" :size="16" :stroke-width="1.8" directional />
                <span>{{ labels.reply || 'Reply' }}</span>
            </button>

            <button type="button" class="t-mail-thread__action" data-testid="mail.thread.reply-all" @click="emit('reply', 'reply-all', item)">
                <UiIcon name="reply-all" :size="16" :stroke-width="1.8" directional />
                <span>{{ labels.replyAll || 'Reply all' }}</span>
            </button>

            <button type="button" class="t-mail-thread__action" data-testid="mail.thread.forward" @click="emit('reply', 'forward', item)">
                <UiIcon name="forward" :size="16" :stroke-width="1.8" directional />
                <span>{{ labels.forward || 'Forward' }}</span>
            </button>
        </footer>
        <span v-html="markers.replyBarAfter"></span>

        <span v-html="markers.itemAfter"></span>
    </article>
</template>
