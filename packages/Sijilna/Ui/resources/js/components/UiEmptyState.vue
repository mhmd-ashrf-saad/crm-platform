<script setup>
import UiIcon from './UiIcon.vue';

defineProps({
    icon: { type: String, default: '' },
    title: { type: String, default: '' },
    description: { type: String, default: '' },
});
</script>

<template>
    <div class='t-empty-state' role='status'>
        <span v-if='icon' class='t-empty-state__icon' aria-hidden='true'>
            <UiIcon :name='icon' :size='20' :stroke-width='1.8' />
        </span>
        <div class='t-empty-state__content'>
            <h3 v-if='title' class='t-empty-state__title'>{{ title }}</h3>
            <p v-if='description' class='t-empty-state__description'>{{ description }}</p>
        </div>
        <div v-if='$slots.actions || $slots.default' class='t-empty-state__actions'>
            <slot name='actions' />
            <slot />
        </div>
    </div>
</template>
