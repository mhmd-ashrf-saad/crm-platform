<script setup>
import { onMounted, ref } from 'vue';
import UiIcon from '../components/UiIcon.vue';

const props = defineProps({
    dark: { type: Boolean, default: false },
    labels: { type: Object, default: () => ({}) },
});

const isDark = ref(props.dark);

function apply() {
    document.documentElement.classList.toggle('dark', isDark.value);
}

function toggle() {
    isDark.value = !isDark.value;

    document.cookie = `dark_mode=${isDark.value ? 1 : 0}; path=/; max-age=2592000; samesite=lax`;
    apply();

    if (window.emitter && typeof window.emitter.emit === 'function') {
        window.emitter.emit('change-theme', isDark.value ? 'dark' : 'light');
    }
}

onMounted(apply);
</script>

<template>
    <button
        type="button"
        class="t-icon-btn t-theme-toggle"
        data-testid="theme-toggle"
        :aria-label="isDark ? labels.light : labels.dark"
        :title="isDark ? labels.light : labels.dark"
        :aria-pressed="String(isDark)"
        @click="toggle"
    >
        <span
            class="t-icon-slot"
            :class="isDark ? 'icon-light' : 'icon-dark'"
            aria-hidden="true"
        >
            <UiIcon :name="isDark ? 'sun' : 'moon'" :size="20" />
        </span>
    </button>
</template>
