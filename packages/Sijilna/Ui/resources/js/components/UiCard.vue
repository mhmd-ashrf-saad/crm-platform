<script setup>
defineProps({
    testid: { type: String, default: '' },
});
</script>

<template>
    <div class="t-card" :data-testid="testid || undefined">
        <slot />
    </div>
</template>
