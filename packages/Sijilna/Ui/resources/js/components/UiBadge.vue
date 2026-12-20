<script setup>
import { computed } from 'vue';

const TONE_MAP = {
    neutral: 'gray',
    info: 'blue',
    success: 'green',
    warning: 'yellow',
    danger: 'red',
};

const props = defineProps({
    tone: { type: String, default: 'neutral' },
    dot: { type: Boolean, default: false },
});

const resolved = computed(() => TONE_MAP[props.tone] || props.tone || 'gray');
</script>

<template>
    <span
        class="t-badge"
        :data-tone="resolved"
        :style="{
            '--si-tag-text': `var(--t-tag-text-${resolved})`,
            '--si-tag-bg': `var(--t-tag-background-${resolved})`,
        }"
    >
        <span v-if="dot" class="t-badge__dot" aria-hidden="true"></span>
        <slot />
    </span>
</template>
