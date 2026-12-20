<script setup>
defineProps({
    title: { type: String, default: '' },
    description: { type: String, default: '' },
});
</script>

<template>
    <div class="t-empty-state">
        <div class="t-empty-state__content">
            <h3
                v-if="title"
                class="t-empty-state__title"
            >
                {{ title }}
            </h3>

            <p
                v-if="description"
                class="t-empty-state__description"
            >
                {{ description }}
            </p>
        </div>

        <div
            v-if="$slots.actions"
            class="t-empty-state__actions"
        >
            <slot name="actions" />
        </div>
    </div>
</template>
