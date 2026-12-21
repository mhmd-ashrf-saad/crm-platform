<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import QuoteItemTable from '../components/QuoteItemTable.vue';
import QuoteTotals from '../components/QuoteTotals.vue';
import { flash, requestJson } from '../lib/http.js';
import { quoteTotals } from '../lib/quote-totals.js';

const props = defineProps({
    items: { type: Array, default: () => [] },
    adjustment: { type: [String, Number], default: '0.0000' },
    lead: { type: Object, default: () => ({ id: '', name: '' }) },
    routes: { type: Object, default: () => ({}) },
    labels: { type: Object, default: () => ({}) },
    currency: { type: Object, default: () => ({}) },
    errors: { type: Object, default: () => ({}) },
    stacked: { type: Object, default: () => ({}) },
});

let rowSequence = 0;

function nextKey() {
    return 'row_' + (++rowSequence);
}

function blankItem() {
    return {
        key: nextKey(),
        id: null,
        product_id: null,
        name: '',
        quantity: '1',
        price: '0.0000',
        total: '0.0000',
        discount_amount: '0.0000',
        tax_amount: '0.0000',
    };
}

function normalise(item) {
    return {
        key: item.id ? 'item_' + item.id : nextKey(),
        id: item.id ?? null,
        product_id: item.product_id ?? null,
        name: item.name ?? '',
        quantity: item.quantity ?? 1,
        price: item.price ?? 0,
        total: item.total ?? 0,
        discount_amount: item.discount_amount ?? 0,
        tax_amount: item.tax_amount ?? 0,
    };
}

const rows = ref(props.items.length ? props.items.map(normalise) : [blankItem()]);
const adjustmentAmount = ref(String(props.adjustment ?? '0.0000'));

const totals = computed(() => quoteTotals(rows.value, adjustmentAmount.value));

function addItem() {
    rows.value.push(blankItem());
}

function removeItem(index) {
    if (rows.value.length === 1) {
        rows.value.splice(0, 1, blankItem());

        return;
    }

    rows.value.splice(index, 1);
}

function setField(index, field, value) {
    const row = rows.value[index];

    if (row) {
        row[field] = value;
    }
}

function selectProduct(index, product) {
    const row = rows.value[index];

    if (! row) {
        return;
    }

    row.product_id = product && product.id ? product.id : null;
    row.name = (product && product.name) || '';
    row.price = (product && product.price) ?? 0;
    row.quantity = (product && product.quantity) ?? 1;
    row.discount_amount = row.discount_amount || 0;
    row.tax_amount = row.tax_amount || 0;
}

function hasProduct(productId) {
    if (productId === null || productId === undefined || productId === '') {
        return false;
    }

    return rows.value.some((row) => String(row.product_id) === String(productId));
}

async function loadLeadProducts(lead) {
    if (! lead || ! lead.id || ! props.routes.leadProducts) {
        return;
    }

    try {
        const payload = await requestJson(props.routes.leadProducts.replace('__LEAD_ID__', String(lead.id)));
        const found = Array.isArray(payload?.data) ? payload.data : [];
        const added = found
            .filter((product) => ! hasProduct(product.product_id))
            .map((product) => normalise({ ...product, id: null }));

        if (added.length) {
            rows.value = rows.value.filter((row) => row.product_id).concat(added);
        }

        if (! found.length) {
            flash('info', props.labels.leadProductsNone || '');
        } else if (! added.length) {
            flash('info', props.labels.leadProductsExisting || '');
        } else {
            flash('success', props.labels.leadProductsAdded || '');
        }
    } catch (error) {
        flash('error', error?.message || props.labels.leadProductsError || '');
    }
}

function onLeadChanged(lead) {
    if (! lead || ! lead.id) {
        return;
    }

    loadLeadProducts(lead);
}

onMounted(() => {
    if (window.emitter) {
        window.emitter.on('si-quote-lead-changed', onLeadChanged);
    }
});

onBeforeUnmount(() => {
    if (window.emitter) {
        window.emitter.off('si-quote-lead-changed', onLeadChanged);
    }
});
</script>

<template>
    <div class="t-quote-builder">
        <QuoteItemTable
            :items="rows"
            :labels="labels"
            :routes="routes"
            :currency="currency"
            :errors="errors"
            :stacked="stacked"
            @add="addItem"
            @remove="removeItem"
            @select-product="selectProduct"
            @set-field="setField"
        />

        <QuoteTotals
            :sub-total="totals.subTotal"
            :discount-amount="totals.discountAmount"
            :tax-amount="totals.taxAmount"
            :adjustment-amount="adjustmentAmount"
            :grand-total="totals.grandTotal"
            :labels="labels"
            :currency="currency"
            :errors="errors"
            @update:adjustment="adjustmentAmount = $event"
        />
    </div>
</template>
