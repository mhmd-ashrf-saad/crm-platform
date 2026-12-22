<script setup>
import { computed } from 'vue';

const props = defineProps({
    title: { type: String, required: true },
    widgetId: { type: String, default: 'widget' },
    testid: { type: String, default: 'widget-card' },
});

const titleId = computed(() => `${props.widgetId}-title`);
</script>

<template>
    <section
        class="t-widget-card"
        :data-testid="testid"
        :aria-labelledby="titleId"
    >
        <header class="t-widget-card__header">
            <h2
                :id="titleId"
                :data-testid="testid + '.title'"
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
