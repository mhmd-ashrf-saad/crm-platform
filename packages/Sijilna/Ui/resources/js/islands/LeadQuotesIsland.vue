<script setup>
import { ref } from 'vue';
import UiIcon from '../components/UiIcon.vue';
import UiRowActions from '../components/UiRowActions.vue';
import { confirmAction, flash, requestJson } from '../lib/http.js';
import { formatMoney } from '../lib/money.js';

const props = defineProps({
    quotes: { type: Array, default: () => [] },
    routes: { type: Object, default: () => ({}) },
    labels: { type: Object, default: () => ({}) },
    permissions: { type: Object, default: () => ({}) },
    currency: { type: Object, default: () => ({}) },
    csrf: { type: String, default: '' },
});

const rows = ref((props.quotes || []).map((quote) => ({ ...quote })));

function replaceToken(route, id) {
    return String(route || '').replace('__ID__', String(id));
}

function editUrl(id) {
    return replaceToken(props.routes.edit, id) + props.routes.editQuery;
}

function printUrl(id) {
    return replaceToken(props.routes.print, id);
}

function can(name) {
    return Boolean(props.permissions && props.permissions[name]);
}

async function sendMail(quote) {
    try {
        const payload = await requestJson(replaceToken(props.routes.mail, quote.id), {
            method: 'POST',
            csrf: props.csrf,
        });

        flash('success', payload?.message || props.labels.mailSent);
    } catch (error) {
        flash('error', error?.message || props.labels.mailFailed);
    }
}

function removeQuote(quote) {
    confirmAction(async () => {
        try {
            const payload = await requestJson(replaceToken(props.routes.delete, quote.id), {
                method: 'DELETE',
                csrf: props.csrf,
            });

            rows.value = rows.value.filter((row) => row.id !== quote.id);

            flash('success', payload?.message || props.labels.deleted);
        } catch (error) {
            flash('error', error?.message || props.labels.deleteFailed);
        }
    });
}
</script>

<template>
    <div class="t-lead-quotes">
        <template v-if="rows.length">
            <div class="t-lead-quotes__scroll">
                <table class="t-lead-quotes__table">
                    <thead>
                        <tr>
                            <th scope="col" class="t-lead-quotes__th">{{ labels.id }}</th>
                            <th scope="col" class="t-lead-quotes__th">{{ labels.subject }}</th>
                            <th scope="col" class="t-lead-quotes__th">{{ labels.expiredAt }}</th>
                            <th scope="col" class="t-lead-quotes__th t-lead-quotes__cell--num">{{ labels.subTotal }}</th>
                            <th scope="col" class="t-lead-quotes__th t-lead-quotes__cell--num">{{ labels.discount }}</th>
                            <th scope="col" class="t-lead-quotes__th t-lead-quotes__cell--num">{{ labels.tax }}</th>
                            <th scope="col" class="t-lead-quotes__th t-lead-quotes__cell--num">{{ labels.adjustment }}</th>
                            <th scope="col" class="t-lead-quotes__th t-lead-quotes__cell--num">{{ labels.grandTotal }}</th>
                            <th scope="col" class="t-lead-quotes__th t-lead-quotes__cell--action">
                                <span class="t-visually-hidden">{{ labels.actions }}</span>
                            </th>
                        </tr>
                    </thead>

                    <tbody>
                        <tr v-for="quote in rows" :key="quote.id" class="t-lead-quotes__row">
                            <td class="t-lead-quotes__cell" dir="ltr">{{ quote.id }}</td>
                            <td class="t-lead-quotes__cell">{{ quote.subject }}</td>
                            <td class="t-lead-quotes__cell" dir="ltr">{{ quote.expired_at }}</td>
                            <td class="t-lead-quotes__cell t-lead-quotes__cell--num">
                                <bdi dir="ltr">{{ formatMoney(quote.sub_total, currency) }}</bdi>
                            </td>
                            <td class="t-lead-quotes__cell t-lead-quotes__cell--num">
                                <bdi dir="ltr">{{ formatMoney(quote.discount_amount, currency) }}</bdi>
                            </td>
                            <td class="t-lead-quotes__cell t-lead-quotes__cell--num">
                                <bdi dir="ltr">{{ formatMoney(quote.tax_amount, currency) }}</bdi>
                            </td>
                            <td class="t-lead-quotes__cell t-lead-quotes__cell--num">
                                <bdi dir="ltr">{{ formatMoney(quote.adjustment_amount, currency) }}</bdi>
                            </td>
                            <td class="t-lead-quotes__cell t-lead-quotes__cell--num">
                                <bdi dir="ltr">{{ formatMoney(quote.grand_total, currency) }}</bdi>
                            </td>
                            <td class="t-lead-quotes__cell t-lead-quotes__cell--action">
                                <div class="t-lead-quotes__action">
                                    <UiRowActions :label="labels.actions">
                                        <template #default="{ close }">
                                            <button
                                                v-if="can('mail')"
                                                type="button"
                                                class="t-menu__item"
                                                role="menuitem"
                                                @click="close(); sendMail(quote)"
                                            >
                                                <UiIcon name="mail" :size="16" />
                                                <span>{{ labels.mail }}</span>
                                            </button>

                                            <a
                                                v-if="can('edit')"
                                                class="t-menu__item"
                                                role="menuitem"
                                                :href="editUrl(quote.id)"
                                                @click="close()"
                                            >
                                                <UiIcon name="pencil" :size="16" />
                                                <span>{{ labels.edit }}</span>
                                            </a>

                                            <a
                                                v-if="can('print')"
                                                class="t-menu__item"
                                                role="menuitem"
                                                :href="printUrl(quote.id)"
                                                target="_blank"
                                                rel="noopener"
                                                @click="close()"
                                            >
                                                <UiIcon name="download" :size="16" />
                                                <span>{{ labels.download }}</span>
                                            </a>

                                            <button
                                                v-if="can('delete')"
                                                type="button"
                                                class="t-menu__item t-menu__item--danger"
                                                role="menuitem"
                                                @click="close(); removeQuote(quote)"
                                            >
                                                <UiIcon name="trash" :size="16" />
                                                <span>{{ labels.delete }}</span>
                                            </button>
                                        </template>
                                    </UiRowActions>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="t-lead-quotes__foot">
                <a class="t-btn t-btn--secondary t-btn--sm" :href="routes.create">
                    <UiIcon name="plus" :size="16" />
                    <span>{{ labels.add }}</span>
                </a>
            </div>
        </template>

        <div v-else class="t-lead-quotes__empty">
            <p class="t-lead-quotes__empty-title">{{ labels.emptyTitle }}</p>
            <p class="t-lead-quotes__empty-copy">{{ labels.emptyInfo }}</p>
            <a class="t-btn t-btn--primary" :href="routes.create">{{ labels.add }}</a>
        </div>
    </div>
</template>
