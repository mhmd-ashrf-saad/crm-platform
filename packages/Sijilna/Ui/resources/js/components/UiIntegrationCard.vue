<script setup>
import UiBadge from './UiBadge.vue';

defineProps({
    name: { type: String, default: '' },
    description: { type: String, default: '' },
    icon: { type: String, default: '' },
    status: { type: String, default: '' },
    statusTone: { type: String, default: 'neutral' },
});
</script>

<template>
    <article class="t-integration-card">
        <div class="t-integration-card__main">
            <span v-if="icon" class="t-integration-card__icon" aria-hidden="true">
                <slot name="icon">{{ icon }}</slot>
            </span>
            <div class="t-integration-card__copy">
                <header class="t-integration-card__header">
                    <h3 class="t-integration-card__name">{{ name }}</h3>
                    <UiBadge v-if="status" :tone="statusTone" dot>{{ status }}</UiBadge>
                </header>
                <p v-if="description" class="t-integration-card__description">{{ description }}</p>
                <slot />
            </div>
        </div>
        <div v-if="$slots.actions" class="t-integration-card__actions">
            <slot name="actions" />
        </div>
    </article>
</template>
