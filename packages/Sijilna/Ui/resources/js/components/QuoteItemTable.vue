<script setup>
import UiIcon from './UiIcon.vue';
import UiNumberInput from './UiNumberInput.vue';
import UiRelationField from './UiRelationField.vue';
import { formatDecimal, formatMoney, parseDecimal } from '../lib/money.js';
import { confirmAction } from '../lib/http.js';

const props = defineProps({
    items: { type: Array, default: () => [] },
    labels: { type: Object, default: () => ({}) },
    routes: { type: Object, default: () => ({}) },
    currency: { type: Object, default: () => ({}) },
    errors: { type: Object, default: () => ({}) },
    stacked: { type: Object, default: () => ({}) },
});

const emit = defineEmits(['add', 'remove', 'select-product', 'set-field']);

const productEndpoints = {
    search: props.routes.productSearch,
};

function inputName(item, index) {
    return item.id ? ('items[' + item.id + ']') : ('items[item_' + index + ']');
}

function errorKey(item, index, field) {
    return inputName(item, index).replace(/\]\[/g, '.').replace(/[\[\]]/g, '') + '.' + field;
}

function fieldError(item, index, field) {
    const list = props.errors ? props.errors[errorKey(item, index, field)] : null;

    if (Array.isArray(list)) {
        return list[0] || '';
    }

    return list || '';
}

function productValue(item) {
    return item.product_id ? { id: item.product_id, name: item.name || '' } : { id: '', name: '' };
}

function lineAmount(item) {
    return formatDecimal(parseDecimal(item.price) * parseDecimal(item.quantity));
}

function lineTotal(item) {
    return formatDecimal(
        parseDecimal(item.price) * parseDecimal(item.quantity)
        + parseDecimal(item.tax_amount)
        - parseDecimal(item.discount_amount)
    );
}

function askRemove(index) {
    confirmAction(() => emit('remove', index));
}
</script>

<template>
    <div class="t-quote-items">
        <table class="t-quote-items__table" :class="stacked.tableClass">
            <thead>
                <tr>
                    <th scope="col" class="t-quote-items__th t-quote-items__th--product">{{ labels.productName }}</th>
                    <th scope="col" class="t-quote-items__th t-quote-items__th--num">{{ labels.quantity }}</th>
                    <th scope="col" class="t-quote-items__th t-quote-items__th--num">{{ labels.price }}</th>
                    <th scope="col" class="t-quote-items__th t-quote-items__th--num">{{ labels.amount }}</th>
                    <th scope="col" class="t-quote-items__th t-quote-items__th--num">{{ labels.discount }}</th>
                    <th scope="col" class="t-quote-items__th t-quote-items__th--num">{{ labels.tax }}</th>
                    <th scope="col" class="t-quote-items__th t-quote-items__th--num">{{ labels.total }}</th>
                    <th v-if="items.length > 1" scope="col" class="t-quote-items__th t-quote-items__th--action">
                        <span class="t-visually-hidden">{{ labels.action }}</span>
                    </th>
                </tr>
            </thead>

            <tbody>
                <tr
                    v-for="(item, index) in items"
                    :key="item.key ?? index"
                    class="t-quote-items__row"
                >
                    <td class="t-quote-items__cell t-quote-items__cell--product" :data-label="labels.productName">
                        <UiRelationField
                            :name="inputName(item, index) + '[product_id]'"
                            :label="labels.productName"
                            hide-label
                            :model-value="productValue(item)"
                            :endpoints="productEndpoints"
                            lookup="products"
                            :placeholder="labels.searchProducts"
                            :search-placeholder="labels.searchProducts"
                            :search-label="labels.search"
                            :loading-label="labels.loading"
                            :no-results-label="labels.noResults"
                            :clear-label="labels.clear"
                            :error="fieldError(item, index, 'product_id')"
                            @select="(product) => $emit('select-product', index, product)"
                        />
                    </td>

                    <td class="t-quote-items__cell t-quote-items__cell--num" :data-label="labels.quantity">
                        <UiNumberInput
                            :name="inputName(item, index) + '[quantity]'"
                            :label="labels.quantity"
                            hide-label
                            :model-value="item.quantity"
                            :error="fieldError(item, index, 'quantity')"
                            @update:model-value="(value) => $emit('set-field', index, 'quantity', value)"
                        />
                    </td>

                    <td class="t-quote-items__cell t-quote-items__cell--num" :data-label="labels.price">
                        <UiNumberInput
                            :name="inputName(item, index) + '[price]'"
                            :label="labels.price"
                            hide-label
                            :model-value="item.price"
                            :error="fieldError(item, index, 'price')"
                            @update:model-value="(value) => $emit('set-field', index, 'price', value)"
                        />
                    </td>

                    <td class="t-quote-items__cell t-quote-items__cell--amount" :data-label="labels.amount">
                        <input type="hidden" :name="inputName(item, index) + '[total]'" :value="lineAmount(item)" />

                        <span class="t-quote-items__money">
                            <bdi dir="ltr">{{ formatMoney(lineAmount(item), currency) }}</bdi>
                        </span>
                    </td>

                    <td class="t-quote-items__cell t-quote-items__cell--num" :data-label="labels.discount">
                        <UiNumberInput
                            :name="inputName(item, index) + '[discount_amount]'"
                            :label="labels.discountAmount"
                            hide-label
                            :model-value="item.discount_amount"
                            :error="fieldError(item, index, 'discount_amount')"
                            @update:model-value="(value) => $emit('set-field', index, 'discount_amount', value)"
                        />
                    </td>

                    <td class="t-quote-items__cell t-quote-items__cell--num" :data-label="labels.tax">
                        <UiNumberInput
                            :name="inputName(item, index) + '[tax_amount]'"
                            :label="labels.taxAmount"
                            hide-label
                            :model-value="item.tax_amount"
                            :error="fieldError(item, index, 'tax_amount')"
                            @update:model-value="(value) => $emit('set-field', index, 'tax_amount', value)"
                        />
                    </td>

                    <td class="t-quote-items__cell t-quote-items__cell--amount" :data-label="labels.total">
                        <input type="hidden" :name="inputName(item, index) + '[final_total]'" :value="lineTotal(item)" />

                        <span class="t-quote-items__money t-quote-items__money--total">
                            <bdi dir="ltr">{{ formatMoney(lineTotal(item), currency) }}</bdi>
                        </span>
                    </td>

                    <td
                        v-if="items.length > 1"
                        class="t-quote-items__cell t-quote-items__cell--action"
                        :class="stacked.actionClass"
                        :data-label="labels.action"
                    >
                        <button
                            type="button"
                            class="t-icon-btn t-icon-btn--sm t-quote-items__remove"
                            :aria-label="labels.removeItem"
                            @click="askRemove(index)"
                        >
                            <UiIcon name="trash" :size="16" />
                        </button>
                    </td>
                </tr>
            </tbody>
        </table>

        <div class="t-quote-items__foot">
            <button type="button" class="t-btn t-btn--secondary t-btn--sm" @click="$emit('add')">
                <UiIcon name="plus" :size="16" />
                <span>{{ labels.addItem }}</span>
            </button>
        </div>
    </div>
</template>
