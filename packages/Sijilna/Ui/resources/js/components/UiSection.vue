<script setup>
defineProps({
    title: { type: String, default: '' },
    description: { type: String, default: '' },
    as: { type: String, default: 'section' },
});
</script>

<template>
    <component :is="as" class="t-section">
        <header v-if="title || description || $slots.actions" class="t-section__header">
            <div class="t-section__copy">
                <h2 v-if="title" class="t-section__title">{{ title }}</h2>
                <p v-if="description" class="t-section__description">{{ description }}</p>
            </div>
            <div v-if="$slots.actions" class="t-section__actions">
                <slot name="actions" />
            </div>
        </header>
        <div class="t-section__body">
            <slot />
        </div>
    </component>
</template>
