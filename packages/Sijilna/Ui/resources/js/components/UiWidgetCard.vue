<script setup>
import { computed } from 'vue';

const props = defineProps({
    title: { type: String, required: true },
    widgetId: { type: String, default: 'widget' },
});

const titleId = computed(() => `${props.widgetId}-title`);
</script>

<template>
    <section
        class="t-widget-card"
        :aria-labelledby="titleId"
    >
        <header class="t-widget-card__header">
            <h2
                :id="titleId"
                class="t-widget-card__title"
            >
                {{ title }}
            </h2>

            <div
                v-if="$slots.actions"
                class="t-widget-card__actions"
            >
                <slot name="actions" />
            </div>
        </header>

        <div class="t-widget-card__content">
            <slot />
        </div>
    </section>
</template>
