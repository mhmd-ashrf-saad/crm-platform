<script setup>
defineProps({
    as: { type: String, default: 'p' },
    size: { type: String, default: '' },
    weight: { type: String, default: '' },
    tone: { type: String, default: 'primary' },
});
</script>

<template>
    <component
        :is="as"
        class="t-text"
        :class="[size ? `t-text--${size}` : null, weight ? `t-text--${weight}` : null, tone !== 'primary' ? `t-text--${tone}` : null]"
    >
        <slot />
    </component>
</template>
