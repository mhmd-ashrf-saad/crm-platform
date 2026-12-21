<script setup>
import { computed } from 'vue';

const props = defineProps({
    name: { type: String, default: '' },
    size: { type: [Number, String], default: 32 },
});

const initials = computed(() => {
    const parts = String(props.name || '').trim().split(/\s+/).filter(Boolean);

    if (! parts.length) {
        return '?';
    }

    return parts.slice(0, 2).map((part) => part[0]).join('').toUpperCase();
});
</script>

<template>
    <span
        class="t-avatar"
        :style="{ '--si-avatar-size': `${size}px` }"
        aria-hidden="true"
    >{{ initials }}</span>
</template>
