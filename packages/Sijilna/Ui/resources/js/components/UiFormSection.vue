<script setup>
defineProps({
    id: { type: String, default: '' },
    title: { type: String, default: '' },
    description: { type: String, default: '' },
});
</script>

<template>
    <section :id="id || undefined" class="t-section">
        <header v-if="title" class="t-section__head">
            <h2 class="t-section__title">{{ title }}</h2>

            <p v-if="description" class="t-section__desc">{{ description }}</p>
        </header>

        <slot />
    </section>
</template>
