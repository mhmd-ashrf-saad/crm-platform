<script setup>
import UiIcon from './UiIcon.vue';

defineProps({
    label: { type: String, required: true },
    icon: { type: String, default: 'dot' },
    size: { type: String, default: 'md' },
    variant: { type: String, default: '' },
    iconSize: { type: [Number, String], default: 20 },
    disabled: { type: Boolean, default: false },
});
</script>

<template>
    <button
        type="button"
        :disabled="disabled"
        :aria-label="label"
        :title="label"
        class="t-icon-btn"
        :class="[size !== 'md' ? `t-icon-btn--${size}` : null, variant ? `t-icon-btn--${variant}` : null]"
    >
        <slot>
            <UiIcon :name="icon" :size="iconSize" />
        </slot>
    </button>
</template>
