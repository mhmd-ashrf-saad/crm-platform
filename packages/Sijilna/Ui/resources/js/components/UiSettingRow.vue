<script setup>
defineProps({
    label: { type: String, default: '' },
    description: { type: String, default: '' },
    forId: { type: String, default: '' },
    stacked: { type: Boolean, default: false },
});
</script>

<template>
    <div class="t-setting-row" :class="{ 't-setting-row--stacked': stacked }">
        <div class="t-setting-row__copy">
            <label v-if="label" class="t-setting-row__label" :for="forId || undefined">{{ label }}</label>
            <p v-if="description" class="t-setting-row__description">{{ description }}</p>
            <slot name="hint" />
        </div>
        <div class="t-setting-row__control">
            <slot />
        </div>
    </div>
</template>
