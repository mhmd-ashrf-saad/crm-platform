<script setup>
defineProps({
    label: { type: String, default: '' },
});
</script>

<template>
    <kbd class="t-kbd" data-testid="kbd"><slot>{{ label }}</slot></kbd>
</template>
