<script setup>
defineProps({
    sidebarWidth: { type: String, default: '360px' },
});
</script>

<template>
    <div class="t-split" :style="{ '--si-split-sidebar': sidebarWidth }">
        <div class="t-split__main">
            <slot />
        </div>

        <div v-if="$slots.sidebar" class="t-split__side">
            <slot name="sidebar" />
        </div>
    </div>
</template>
