<script setup>
defineProps({
    label: { type: String, default: '' },
    size: { type: [Number, String], default: 16 },
});
</script>

<template>
    <span
        class="t-spinner"
        role="status"
        :aria-label="label || undefined"
        :style="{ '--si-spinner-size': `${size}px` }"
    ></span>
</template>
