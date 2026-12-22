<script setup>
defineProps({
    sticky: { type: Boolean, default: true },
    dirty: { type: Boolean, default: false },
    testid: { type: String, default: 'save-bar' },
});
</script>

<template>
    <div class="t-save-bar" :data-testid="testid" :class="{ 't-save-bar--sticky': sticky, 't-save-bar--dirty': dirty }">
        <div class="t-save-bar__leading">
            <slot name="leading" />
        </div>
        <div class="t-save-bar__actions">
            <slot />
        </div>
    </div>
</template>
