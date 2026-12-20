<script setup>
import UiCheckbox from './UiCheckbox.vue';

defineProps({
    checked: { type: Boolean, default: false },
    indeterminate: { type: Boolean, default: false },
    label: { type: String, default: '' },
    header: { type: Boolean, default: false },
});

const emit = defineEmits(['toggle']);
</script>

<template>
    <div
        class="t-datagrid__cell t-datagrid__checkbox-cell"
        :role="header ? 'columnheader' : 'gridcell'"
    >
        <UiCheckbox
            :model-value="checked"
            :indeterminate="indeterminate"
            :label="label"
            @update:model-value="emit('toggle')"
        />
    </div>
</template>
