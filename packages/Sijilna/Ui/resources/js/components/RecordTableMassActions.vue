<script setup>
import { ref } from 'vue';
import UiIcon from './UiIcon.vue';

defineProps({
    actions: { type: Array, default: () => [] },
    count: { type: Number, default: 0 },
    labels: { type: Object, default: () => ({}) },
});

const emit = defineEmits(['clear', 'perform']);

const openMenu = ref(null);

function toggleMenu(index) {
    openMenu.value = openMenu.value === index ? null : index;
}

function perform(action, option = null) {
    openMenu.value = null;
    emit('perform', action, option);
}
</script>

<template>
    <div class="t-datagrid__mass-actions" role="status" aria-live="polite">
        <span class="t-datagrid__mass-count">{{ labels.selected.replace(':total', String(count)) }}</span>

        <template v-for="(action, index) in actions" :key="action.title">
            <div v-if="action.options && action.options.length" class="t-dropdown">
                <button
                    type="button"
                    class="t-btn t-btn--secondary t-btn--sm"
                    :aria-expanded="openMenu === index ? 'true' : 'false'"
                    @click="toggleMenu(index)"
                >
                    <span>{{ action.title }}</span>
                    <UiIcon name="chevron-down" :size="12" :stroke-width="2" />
                </button>
                <div v-if="openMenu === index" class="t-dropdown__panel t-datagrid__mass-menu" role="menu">
                    <button
                        v-for="option in action.options"
                        :key="option.value"
                        type="button"
                        class="t-dropdown__item"
                        role="menuitem"
                        @click="perform(action, option)"
                    >
                        {{ option.label }}
                    </button>
                </div>
            </div>

            <button
                v-else
                type="button"
                class="t-btn t-btn--sm"
                :class="action.icon === 'icon-delete' ? 't-btn--danger' : 't-btn--secondary'"
                @click="perform(action)"
            >
                {{ action.title }}
            </button>
        </template>

        <button
            type="button"
            class="t-icon-btn t-icon-btn--sm"
            :aria-label="labels.clearSelection"
            :title="labels.clearSelection"
            @click="emit('clear')"
        >
            <UiIcon name="close" :size="14" :stroke-width="2" />
        </button>
    </div>
</template>
