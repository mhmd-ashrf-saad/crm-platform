<script setup>
import { ref } from 'vue';
import UiRelationField from '../components/UiRelationField.vue';

const props = defineProps({
    lead: { type: Object, default: () => ({ id: '', name: '' }) },
    endpoints: { type: Object, default: () => ({}) },
    labels: { type: Object, default: () => ({}) },
});

const selected = ref(props.lead && props.lead.id ? { id: String(props.lead.id), name: props.lead.name || '' } : { id: '', name: '' });

function onSelect(lead) {
    selected.value = lead && lead.id ? { id: String(lead.id), name: lead.name || '' } : { id: '', name: '' };

    if (window.emitter) {
        window.emitter.emit('si-quote-lead-changed', selected.value);
    }
}
</script>

<template>
    <UiRelationField
        name="lead_id"
        :label="labels.label"
        :model-value="selected"
        :endpoints="endpoints"
        lookup="leads"
        label-key="title"
        :placeholder="labels.placeholder"
        :search-placeholder="labels.placeholder"
        :search-label="labels.search"
        :loading-label="labels.loading"
        :no-results-label="labels.noResults"
        :clear-label="labels.clear"
        @select="onSelect"
    />
</template>
