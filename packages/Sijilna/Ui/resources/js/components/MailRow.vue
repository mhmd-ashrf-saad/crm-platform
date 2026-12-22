<script setup>
import { computed } from 'vue';
import UiCheckbox from './UiCheckbox.vue';
import UiIcon from './UiIcon.vue';
import UiAvatar from './UiAvatar.vue';

const props = defineProps({
    record: { type: Object, required: true },
    selected: { type: Boolean, default: false },
    labels: { type: Object, default: () => ({}) },
});

const emit = defineEmits(['toggle', 'open']);

const sender = computed(() => {
    const raw = props.record.name || props.record.from || '';

    return String(raw).replace(/^"|"$/g, '');
});

const preview = computed(() => {
    const raw = String(props.record.reply || '');

    if (! raw) {
        return '';
    }

    const text = raw
        .replace(/<(script|style)[\s\S]*?<\/\1>/gi, ' ')
        .replace(/<[^>]+>/g, ' ')
        .replace(/&nbsp;/g, ' ')
        .replace(/\s+/g, ' ')
        .trim();

    return text.length > 120 ? `${text.slice(0, 120)}…` : text;
});

const tags = computed(() => (Array.isArray(props.record.tags) ? props.record.tags : []));

const hasAttachments = computed(() => Boolean(props.record.attachments && String(props.record.attachments).trim()));

const unread = computed(() => ! Number(props.record.is_read));

function tagStyle(tag) {
    const color = tag?.color || '#6B7280';

    return {
        backgroundColor: `${color}22`,
        color,
        borderColor: `${color}55`,
    };
}

const action = computed(() => {
    const actions = props.record.actions || [];

    return actions.find((item) => ['view', 'edit'].includes(item.index)) || actions[0] || null;
});

function open() {
    emit('open', action.value);
}
</script>

<template>
    <div
        class="t-mail-row"
        data-testid="mail.row"
        :data-record-id="record.id"
        :data-subject="record.subject"
        :class="{ 't-mail-row--unread': unread, 't-mail-row--selected': selected }"
        role="row"
        tabindex="0"
        @click="open"
        @keydown.enter.prevent="open"
        @keydown.space.prevent="open"
    >
        <div class="t-mail-row__check" @click.stop>
            <UiCheckbox
                testid="mail.row-checkbox"
                :model-value="selected"
                :label="labels.selectRecord || 'Select record'"
                @update:model-value="emit('toggle', record)"
            />
        </div>

        <div class="t-mail-row__sender">
            <span v-if="unread" class="t-mail-row__dot" :aria-label="labels.unread || 'Unread'"></span>

            <UiAvatar :name="sender" :size="28" />

            <span class="t-mail-row__name" :title="sender">{{ sender || '—' }}</span>
        </div>

        <div class="t-mail-row__content">
            <div class="t-mail-row__subjectline">
                <UiIcon v-if="hasAttachments" name="paperclip" :size="14" :stroke-width="1.8" class="t-mail-row__clip" />

                <span v-for="tag in tags" :key="tag.name" class="t-mail-row__tag" :style="tagStyle(tag)">{{ tag.name }}</span>

                <p class="t-mail-row__subject" data-testid="mail.row.subject">{{ record.subject || labels.noSubject || '(no subject)' }}</p>
            </div>

            <p class="t-mail-row__preview">{{ preview }}</p>
        </div>

        <div class="t-mail-row__date">
            <bdi>{{ record.created_at }}</bdi>
        </div>
    </div>
</template>
