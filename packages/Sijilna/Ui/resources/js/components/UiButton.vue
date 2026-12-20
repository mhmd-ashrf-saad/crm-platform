<script setup>
defineProps({
    variant: { type: String, default: 'secondary' },
    size: { type: String, default: 'md' },
    type: { type: String, default: 'button' },
    disabled: { type: Boolean, default: false },
});
</script>

<template>
    <button
        :type="type"
        :disabled="disabled"
        class="t-btn"
        :class="[`t-btn--${variant}`, size !== 'md' ? `t-btn--${size}` : null]"
    >
        <slot />
    </button>
</template>
