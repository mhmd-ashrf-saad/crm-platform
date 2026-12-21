<script setup>
import { computed } from 'vue';
import UiNumberInput from './UiNumberInput.vue';
import { formatMoney } from '../lib/money.js';

const props = defineProps({
    subTotal: { type: [String, Number], default: '0.0000' },
    discountAmount: { type: [String, Number], default: '0.0000' },
    taxAmount: { type: [String, Number], default: '0.0000' },
    adjustmentAmount: { type: [String, Number], default: '0.0000' },
    grandTotal: { type: [String, Number], default: '0.0000' },
    labels: { type: Object, default: () => ({}) },
    currency: { type: Object, default: () => ({}) },
    errors: { type: Object, default: () => ({}) },
});

defineEmits(['update:adjustment']);

const adjustmentError = computed(() => {
    const list = props.errors ? props.errors.adjustment_amount : null;

    if (Array.isArray(list)) {
        return list[0] || '';
    }

    return list || '';
});
</script>

<template>
    <div class="t-quote-totals" role="group" :aria-label="labels.summary || labels.grandTotal">
        <input type="hidden" name="sub_total" :value="subTotal" />
        <input type="hidden" name="discount_amount" :value="discountAmount" />
        <input type="hidden" name="tax_amount" :value="taxAmount" />
        <input type="hidden" name="grand_total" :value="grandTotal" />

        <dl class="t-quote-totals__list">
            <div class="t-quote-totals__row">
                <dt>{{ labels.subTotal }}</dt>
                <dd><bdi dir="ltr">{{ formatMoney(subTotal, currency) }}</bdi></dd>
            </div>

            <div class="t-quote-totals__row">
                <dt>{{ labels.totalDiscount }}</dt>
                <dd><bdi dir="ltr">{{ formatMoney(discountAmount, currency) }}</bdi></dd>
            </div>

            <div class="t-quote-totals__row">
                <dt>{{ labels.totalTax }}</dt>
                <dd><bdi dir="ltr">{{ formatMoney(taxAmount, currency) }}</bdi></dd>
            </div>

            <div class="t-quote-totals__row t-quote-totals__row--adjustment">
                <dt class="t-quote-totals__label">
                    <label for="adjustment_amount">{{ labels.totalAdjustment }}</label>
                </dt>
                <dd class="t-quote-totals__control">
                    <UiNumberInput
                        id="adjustment_amount"
                        name="adjustment_amount"
                        :label="labels.adjustmentAmount"
                        hide-label
                        :model-value="adjustmentAmount"
                        :error="adjustmentError"
                        @update:model-value="$emit('update:adjustment', $event)"
                    />
                </dd>
            </div>

            <div class="t-quote-totals__row t-quote-totals__row--grand">
                <dt>{{ labels.grandTotal }}</dt>
                <dd><bdi dir="ltr">{{ formatMoney(grandTotal, currency) }}</bdi></dd>
            </div>
        </dl>
    </div>
</template>
