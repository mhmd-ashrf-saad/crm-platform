<script setup>
defineProps({
    title: { type: String, default: '' },
    sticky: { type: Boolean, default: true },
    width: { type: String, default: 'var(--sijilna-ui-side-panel-width)' },
});
</script>

<template>
    <aside
        class="t-side-panel"
        :class="{ 't-side-panel--sticky': sticky }"
        :style="{ '--si-side-panel-width': width }"
    >
        <header v-if="title || $slots.header" class="t-side-panel__head">
            <slot name="header">
                <h2 class="t-side-panel__title">{{ title }}</h2>
            </slot>
        </header>

        <div class="t-side-panel__body">
            <slot />
        </div>

        <footer v-if="$slots.footer" class="t-side-panel__foot">
            <slot name="footer" />
        </footer>
    </aside>
</template>
