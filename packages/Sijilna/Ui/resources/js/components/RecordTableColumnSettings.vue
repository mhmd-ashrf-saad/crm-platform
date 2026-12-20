<script setup>
import { onBeforeUnmount, onMounted, ref } from 'vue';
import UiCheckbox from './UiCheckbox.vue';
import UiIcon from './UiIcon.vue';

defineProps({
    columns: { type: Array, default: () => [] },
    labels: { type: Object, default: () => ({}) },
});

const emit = defineEmits(['toggle']);

const open = ref(false);
const root = ref(null);

function onDocumentClick(event) {
    if (root.value && ! root.value.contains(event.target)) {
        open.value = false;
    }
}

function onKeydown(event) {
    if (event.key === 'Escape') {
        open.value = false;
    }
}

onMounted(() => {
    document.addEventListener('click', onDocumentClick, true);
    document.addEventListener('keydown', onKeydown);
});

onBeforeUnmount(() => {
    document.removeEventListener('click', onDocumentClick, true);
    document.removeEventListener('keydown', onKeydown);
});
</script>

<template>
    <div ref="root" class="t-datagrid__column-settings t-dropdown">
        <button
            type="button"
            class="t-icon-btn t-icon-btn--sm icon-setting"
            :aria-label="labels.columnSettings"
            :title="labels.columnSettings"
            :aria-expanded="open ? 'true' : 'false'"
            @click.stop="open = ! open"
        >
            <UiIcon name="columns" :size="16" :stroke-width="1.8" />
        </button>

        <div v-if="open" class="t-dropdown__panel t-datagrid__column-settings-panel" role="menu">
            <p class="t-datagrid__panel-title">{{ labels.columnSettings }}</p>
            <ul class="t-datagrid__column-list">
                <li v-for="column in columns" :key="column.index">
                    <label class="t-datagrid__column-item">
                        <UiCheckbox
                            :model-value="Boolean(column.visibility)"
                            :label="column.label"
                            @update:model-value="emit('toggle', column, ! column.visibility)"
                        />
                        <span class="t-datagrid__column-label" v-html="column.label"></span>
                    </label>
                </li>
            </ul>
        </div>
    </div>
</template>
