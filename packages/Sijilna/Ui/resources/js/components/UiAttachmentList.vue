<script setup>
import { computed } from 'vue';
import UiIcon from './UiIcon.vue';

const props = defineProps({
    attachments: { type: Array, default: () => [] },
    downloadUrl: { type: String, default: '' },
    labels: { type: Object, default: () => ({}) },
});

function iconFor(path) {
    const value = String(path || '');

    if (/\.(jpe?g|png|gif|webp|svg|bmp)$/i.test(value)) {
        return 'image';
    }

    if (/\.(mp4|avi|mov|wmv|mkv|webm)$/i.test(value)) {
        return 'video';
    }

    if (/\.(pdf|docx?|xlsx?|pptx?|txt|csv)$/i.test(value)) {
        return 'file';
    }

    return 'paperclip';
}

const items = computed(() => props.attachments.map((attachment) => ({
    ...attachment,
    filename: attachment.name || attachment.path || '',
    icon: iconFor(attachment.path || attachment.name),
})));
</script>

<template>
    <ul v-if="items.length" class="t-attachments">
        <li v-for="attachment in items" :key="attachment.id" class="t-attachment">
            <UiIcon :name="attachment.icon" :size="16" :stroke-width="1.8" />

            <span class="t-attachment__name">
                <bdi>{{ attachment.filename }}</bdi>
            </span>

            <a
                v-if="downloadUrl"
                class="t-attachment__download"
                :href="`${downloadUrl}/${attachment.id}`"
                target="_blank"
                rel="noopener"
                :aria-label="labels.download || 'Download'"
                :title="labels.download || 'Download'"
            >
                <UiIcon name="download" :size="14" :stroke-width="2" />
            </a>
        </li>
    </ul>
</template>
