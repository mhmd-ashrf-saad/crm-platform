<script setup>
defineProps({
    label: { type: String, default: '' },
});
</script>

<template>
    <kbd class="t-kbd"><slot>{{ label }}</slot></kbd>
</template>
