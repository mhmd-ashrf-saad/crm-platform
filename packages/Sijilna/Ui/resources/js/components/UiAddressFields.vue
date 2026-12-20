<script setup>
import { computed } from 'vue';
import UiTextInput from './UiTextInput.vue';
import UiTextarea from './UiTextarea.vue';
import UiSelect from './UiSelect.vue';

const props = defineProps({
    code: { type: String, required: true },
    value: { type: Object, default: () => ({}) },
    labels: { type: Object, default: () => ({}) },
    countries: { type: Array, default: () => [] },
    states: { type: Object, default: () => ({}) },
    required: { type: Boolean, default: false },
    errors: { type: Object, default: () => ({}) },
});

const emit = defineEmits(['update:value']);

const country = computed(() => (props.value && props.value.country) || '');
const stateOptions = computed(() => {
    const list = (props.states && props.states[country.value]) || [];

    return list.map((state) => ({ value: state.code, label: state.name }));
});
const hasStates = computed(() => stateOptions.value.length > 0);
const countryOptions = computed(() => props.countries || []);

function update(field, val) {
    emit('update:value', { ...(props.value || {}), [field]: val });
}
</script>

<template>
    <div class="t-address" :data-address="code">
        <div class="t-form-grid">
            <div class="t-form-grid__full">
                <UiTextarea
                    :name="code + '[address]'"
                    :label="labels.address || 'Address'"
                    :required="required"
                    :rows="3"
                    :model-value="value?.address ?? ''"
                    :error="errors.address || ''"
                    @update:model-value="update('address', $event)"
                />
            </div>

            <UiSelect
                :name="code + '[country]'"
                :label="labels.country || 'Country'"
                :required="required"
                :placeholder="labels.selectCountry || 'Select Country'"
                :options="countryOptions"
                :model-value="country"
                :error="errors.country || ''"
                @update:model-value="update('country', $event)"
            />

            <UiSelect
                v-if="hasStates"
                :name="code + '[state]'"
                :label="labels.state || 'State'"
                :required="required"
                :placeholder="labels.selectState || 'Select State'"
                :options="stateOptions"
                :model-value="value?.state ?? ''"
                :error="errors.state || ''"
                @update:model-value="update('state', $event)"
            />

            <UiTextInput
                v-else
                :name="code + '[state]'"
                :label="labels.state || 'State'"
                :model-value="value?.state ?? ''"
                :error="errors.state || ''"
                @update:model-value="update('state', $event)"
            />

            <UiTextInput
                :name="code + '[city]'"
                :label="labels.city || 'City'"
                :required="required"
                :model-value="value?.city ?? ''"
                :error="errors.city || ''"
                @update:model-value="update('city', $event)"
            />

            <UiTextInput
                :name="code + '[postcode]'"
                :label="labels.postcode || 'Postcode'"
                :required="required"
                :model-value="value?.postcode ?? ''"
                :error="errors.postcode || ''"
                @update:model-value="update('postcode', $event)"
            />
        </div>
    </div>
</template>
