<script setup>
/* Record-show layout container: side panel (360px, stacked below 1024)
 * + main column, on Twenty's spacing/radius tokens. Used by island-owned
 * record pages; the Blade record view mirrors it with the same t-record-show
 * classes. */
defineProps({
    title: { type: String, default: '' },
});
</script>

<template>
    <div class="t-record-show">
        <div class="t-record-show__side">
            <slot name="side" />
        </div>
        <div class="t-record-show__main">
            <slot />
        </div>
    </div>
</template>
