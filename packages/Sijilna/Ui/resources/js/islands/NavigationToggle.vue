<script setup>
import UiIcon from '../components/UiIcon.vue';
import { drawerState } from '../state/drawer.js';

defineProps({
    labels: { type: Object, default: () => ({}) },
});
</script>

<template>
    <button
        type="button"
        class="t-icon-btn t-menu-toggle"
        :aria-label="drawerState.open ? labels.close : labels.open"
        :title="drawerState.open ? labels.close : labels.open"
        :aria-expanded="String(drawerState.open)"
        aria-controls="admin-sidebar"
        @click="drawerState.open = !drawerState.open"
    >
        <i class="icon-menu t-icon-slot" aria-hidden="true">
            <UiIcon name="menu" :size="20" />
        </i>
    </button>
</template>
