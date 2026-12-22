<script setup>
import { computed } from 'vue';
import UiIcon from './UiIcon.vue';

const props = defineProps({
    label: { type: String, required: true },
    value: { type: [String, Number], default: '' },
    progress: { type: [Number, String], default: null },
    tone: { type: String, default: 'default' },
    trend: { type: Object, default: () => ({ up: '', down: '' }) },
});

const numericProgress = computed(() => {
    if (props.progress === null || props.progress === undefined || props.progress === '') {
        return null;
    }

    const value = Number(props.progress);

    return Number.isFinite(value) ? value : null;
});

const direction = computed(() => {
    if (numericProgress.value === null) {
        return null;
    }

    if (numericProgress.value < 0) {
        return 'down';
    }

    return numericProgress.value > 0 ? 'up' : 'flat';
});

const directionWord = computed(() => {
    if (direction.value === 'up') {
        return props.trend.up || '';
    }

    if (direction.value === 'down') {
        return props.trend.down || '';
    }

    return '';
});
</script>

<template>
    <div
        class="t-dashboard-card"
        data-testid="dashboard-card"
        :class="tone !== 'default' ? `t-dashboard-card--${tone}` : null"
    >
        <p class="t-dashboard-card__label" data-testid="dashboard-card.label">{{ label }}</p>

        <div class="t-dashboard-card__row">
            <p
                class="t-dashboard-card__value"
                data-testid="dashboard-card.value"
                :class="tone !== 'default' ? `t-dashboard-card__value--${tone}` : null"
            >
                {{ value }}
            </p>

            <p
                v-if="direction"
                class="t-dashboard-card__delta"
                :class="`t-dashboard-card__delta--${direction}`"
            >
                <UiIcon
                    :name="direction === 'down' ? 'chevron-down' : 'chevron-up'"
                    :size="14"
                />

                <span
                    v-if="directionWord"
                    class="t-sr-only"
                >{{ directionWord }}</span>

                <span>{{ Math.abs(numericProgress).toFixed(2) }}%</span>
            </p>
        </div>
    </div>
</template>
