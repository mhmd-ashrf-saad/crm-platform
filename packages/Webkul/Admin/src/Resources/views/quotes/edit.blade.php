<x-admin::layouts>
    <x-slot:title>
        @lang('admin::app.quotes.edit.title')
    </x-slot>

    @php
        $quoteCurrency = [
            'code' => config('app.currency'),
            'symbol' => core()->currencySymbol(config('app.currency')),
        ];

        $quoteLead = ['id' => '', 'name' => ''];

        if (! empty($lookUpEntityData)) {
            $quoteLead = [
                'id' => is_object($lookUpEntityData) ? $lookUpEntityData->id : ($lookUpEntityData['id'] ?? ''),
                'name' => is_object($lookUpEntityData) ? $lookUpEntityData->name : ($lookUpEntityData['name'] ?? ''),
            ];
        } elseif (! empty($linkedLead)) {
            $quoteLead = ['id' => $linkedLead->id, 'name' => $linkedLead->title];
        }

        $quoteItems = collect($initialQuoteItems ?? [])->map(fn ($item) => [
            'id' => $item->id ?? null,
            'product_id' => $item->product_id ?? null,
            'name' => $item->name ?? '',
            'quantity' => $item->quantity ?? 1,
            'price' => $item->price ?? 0,
            'total' => $item->total ?? 0,
            'discount_amount' => $item->discount_amount ?? 0,
            'tax_amount' => $item->tax_amount ?? 0,
        ])->values()->all();

        $quoteItemLabels = [
            'productName' => trans('admin::app.quotes.create.product-name'),
            'quantity' => trans('admin::app.quotes.create.quantity'),
            'price' => trans('admin::app.quotes.create.price'),
            'amount' => trans('admin::app.quotes.create.amount'),
            'discount' => trans('admin::app.quotes.create.discount'),
            'tax' => trans('admin::app.quotes.create.tax'),
            'total' => trans('admin::app.quotes.create.total'),
            'action' => trans('admin::app.quotes.create.action'),
            'discountAmount' => trans('admin::app.quotes.create.discount-amount'),
            'taxAmount' => trans('admin::app.quotes.create.tax-amount'),
            'addItem' => trans('admin::app.quotes.create.add-item'),
            'removeItem' => trans('admin::app.quotes.common.remove-item'),
            'searchProducts' => trans('admin::app.quotes.create.search-products'),
            'search' => trans('admin::app.components.lookup.search'),
            'loading' => trans('admin::app.quotes.common.loading'),
            'noResults' => trans('admin::app.components.lookup.no-results'),
            'clear' => trans('admin::app.quotes.common.clear'),
            'subTotal' => trans('admin::app.quotes.create.sub-total', ['symbol' => $quoteCurrency['symbol']]),
            'totalDiscount' => trans('admin::app.quotes.create.total-discount', ['symbol' => $quoteCurrency['symbol']]),
            'totalTax' => trans('admin::app.quotes.create.total-tax', ['symbol' => $quoteCurrency['symbol']]),
            'totalAdjustment' => trans('admin::app.quotes.create.total-adjustment', ['symbol' => $quoteCurrency['symbol']]),
            'grandTotal' => trans('admin::app.quotes.create.grand-total', ['symbol' => $quoteCurrency['symbol']]),
            'adjustmentAmount' => trans('admin::app.quotes.create.adjustment-amount'),
            'summary' => trans('admin::app.quotes.create.quote-items'),
            'leadProductsNone' => trans('admin::app.quotes.common.lead-products-none'),
            'leadProductsAdded' => trans('admin::app.quotes.common.lead-products-added'),
            'leadProductsExisting' => trans('admin::app.quotes.common.lead-products-existing'),
            'leadProductsError' => trans('admin::app.quotes.common.lead-products-error'),
        ];

        $quoteLeadLabels = [
            'label' => trans('admin::app.quotes.create.link-to-lead'),
            'placeholder' => trans('admin::app.components.lookup.click-to-add'),
            'search' => trans('admin::app.components.lookup.search'),
            'loading' => trans('admin::app.quotes.common.loading'),
            'noResults' => trans('admin::app.components.lookup.no-results'),
            'clear' => trans('admin::app.quotes.common.clear'),
        ];

        $quoteBuilderConfig = [
            'items' => $quoteItems,
            'adjustment' => (string) ($quote->adjustment_amount ?? '0.0000'),
            'lead' => $quoteLead,
            'routes' => [
                'productSearch' => route('admin.products.search'),
                'leadProducts' => route('admin.quotes.lead_products', ['lead_id' => '__LEAD_ID__']),
            ],
            'labels' => $quoteItemLabels,
            'currency' => $quoteCurrency,
            'errors' => $errors->getBag('default')->toArray(),
            'stacked' => [
                'tableClass' => 'line-items-table',
                'actionClass' => 'line-items-action',
            ],
        ];

        $quoteLeadConfig = [
            'lead' => $quoteLead,
            'endpoints' => [
                'search' => route('admin.leads.search'),
            ],
            'labels' => $quoteLeadLabels,
        ];

        $sameAsBilling = (bool) (old('shipping_address_same_as_billing')
            ?? (! empty($quote->shipping_address) && $quote->shipping_address == $quote->billing_address));
    @endphp

    {!! view_render_event('admin.contacts.quotes.edit.form_controls.before', ['quote' => $quote]) !!}

    <x-admin::form
        :action="route('admin.quotes.update', $quote->id) . '?' . http_build_query(array_merge(
            request()->route()->parameters(),
            request()->all()
        ))"
        method="PUT"
    >
        <div class="flex flex-col gap-4">
            <header class="t-page-header">
                <div class="t-page-header__copy">
                    <x-admin::breadcrumbs
                        name="quotes.edit"
                        :entity="$quote"
                    />

                    <h1 class="t-page-header__title">
                        @lang('admin::app.quotes.edit.title')
                    </h1>
                </div>

                <div class="t-page-header__actions">
                    {!! view_render_event('admin.contacts.quotes.edit.save_button.before', ['quote' => $quote]) !!}

                    <button
                        type="submit"
                        class="t-btn t-btn--primary"
                    >
                        @lang('admin::app.quotes.edit.save-btn')
                    </button>

                    {!! view_render_event('admin.contacts.quotes.edit.save_button.after', ['quote' => $quote]) !!}
                </div>
            </header>

            <div class="t-quote-card">
                <nav class="t-quote-builder__tabs">
                    {!! view_render_event('admin.contacts.quotes.edit.tags.before', ['quote' => $quote]) !!}

                    <a
                        class="t-quote-tab"
                        href="#quote-info"
                    >
                        @lang('admin::app.quotes.create.quote-info')
                    </a>

                    <a
                        class="t-quote-tab"
                        href="#address-info"
                    >
                        @lang('admin::app.quotes.create.address-info')
                    </a>

                    <a
                        class="t-quote-tab"
                        href="#quote-items"
                    >
                        @lang('admin::app.quotes.create.quote-items')
                    </a>

                    {!! view_render_event('admin.contacts.quotes.edit.tags.after', ['quote' => $quote]) !!}
                </nav>

                <div class="t-quote-section-stack">
                    {!! view_render_event('admin.contacts.quotes.edit.quote_information.before', ['quote' => $quote]) !!}

                    <section
                        id="quote-info"
                        class="t-section"
                    >
                        <header class="t-section__head">
                            <h2 class="t-section__title">
                                @lang('admin::app.quotes.create.quote-info')
                            </h2>

                            <p class="t-section__desc">
                                @lang('admin::app.quotes.create.quote-info-info')
                            </p>
                        </header>

                        <div class="t-quote-form-grid">
                            <div class="t-quote-section-stack">
                                <x-admin::attributes
                                    :custom-attributes="app('Webkul\Attribute\Repositories\AttributeRepository')->findWhere([
                                        'entity_type' => 'quotes',
                                        ['code', 'IN', ['subject']],
                                    ])"
                                    :custom-validations="[
                                        'expired_at' => [
                                            'required',
                                            'date_format:yyyy-MM-dd',
                                            'after:' .  \Carbon\Carbon::yesterday()->format('Y-m-d')
                                        ],
                                    ]"
                                    :entity="$quote"
                                />

                                <x-admin::attributes
                                    :custom-attributes="app('Webkul\Attribute\Repositories\AttributeRepository')->findWhere([
                                        'entity_type' => 'quotes',
                                        ['code', 'IN', ['description']],
                                    ])"
                                    :custom-validations="[
                                        'expired_at' => [
                                            'required',
                                            'date_format:yyyy-MM-dd',
                                            'after:' .  \Carbon\Carbon::yesterday()->format('Y-m-d')
                                        ],
                                    ]"
                                    :entity="$quote"
                                />

                                <div class="t-form-grid">
                                    <x-admin::attributes
                                        :custom-attributes="app('Webkul\Attribute\Repositories\AttributeRepository')->findWhere([
                                            'entity_type' => 'quotes',
                                            ['code', 'IN', ['expired_at', 'user_id']],
                                        ])->sortBy('sort_order')"
                                        :custom-validations="[
                                            'expired_at' => [
                                                'required',
                                                'date_format:yyyy-MM-dd',
                                                'after:' .  \Carbon\Carbon::yesterday()->format('Y-m-d')
                                            ],
                                        ]"
                                        :entity="$quote"
                                    />
                                </div>

                                <x-admin::attributes
                                    :custom-attributes="app('Webkul\Attribute\Repositories\AttributeRepository')->findWhere([
                                        'entity_type' => 'quotes',
                                        ['code', 'IN', ['person_id']],
                                    ])->sortBy('sort_order')"
                                    :custom-validations="[
                                        'expired_at' => [
                                            'required',
                                            'date_format:yyyy-MM-dd',
                                            'after:' .  \Carbon\Carbon::yesterday()->format('Y-m-d')
                                        ],
                                    ]"
                                    :entity="$quote"
                                />

                                <x-sijilna-ui::island
                                    name="quote-lead"
                                    :config="$quoteLeadConfig"
                                />

                                <x-admin::attributes
                                    :custom-attributes="app('Webkul\Attribute\Repositories\AttributeRepository')->findWhere([
                                        'entity_type' => 'quotes',
                                        'is_user_defined' => 1,
                                    ])->sortBy('sort_order')"
                                    :custom-validations="[
                                        'expired_at' => [
                                            'required',
                                            'date_format:yyyy-MM-dd',
                                            'after:' .  \Carbon\Carbon::yesterday()->format('Y-m-d')
                                        ],
                                    ]"
                                    :entity="$quote"
                                />
                            </div>
                        </div>
                    </section>

                    {!! view_render_event('admin.contacts.quotes.edit.quote_information.after', ['quote' => $quote]) !!}

                    {!! view_render_event('admin.contacts.quotes.edit.address_information.before', ['quote' => $quote]) !!}

                    <section
                        id="address-info"
                        class="t-section"
                    >
                        <header class="t-section__head">
                            <h2 class="t-section__title">
                                @lang('admin::app.quotes.create.address-info')
                            </h2>

                            <p class="t-section__desc">
                                @lang('admin::app.quotes.create.address-info-info')
                            </p>
                        </header>

                        <div class="t-quote-form-grid">
                            <div class="t-quote-section-stack">
                                <x-admin::attributes
                                    :custom-attributes="app('Webkul\Attribute\Repositories\AttributeRepository')->findWhere([
                                        'entity_type' => 'quotes',
                                        ['code', 'IN', ['billing_address']],
                                    ])"
                                    :custom-validations="[
                                        'billing_address' => [
                                            'max:100',
                                        ],
                                    ]"
                                    :entity="$quote"
                                />

                                <input
                                    type="hidden"
                                    name="shipping_address_same_as_billing"
                                    value="0"
                                />

                                <x-admin::form.control-group class="!mb-4">
                                    <x-admin::form.control-group.label class="!text-sm">
                                        @lang('admin::app.quotes.create.same-as-billing')
                                    </x-admin::form.control-group.label>

                                    <x-admin::form.control-group.control
                                        type="switch"
                                        name="shipping_address_same_as_billing"
                                        value="1"
                                        :label="trans('admin::app.quotes.create.same-as-billing')"
                                        :checked="$sameAsBilling"
                                    />
                                </x-admin::form.control-group>

                                <div
                                    id="quote-shipping-address"
                                    @if ($sameAsBilling) hidden @endif
                                >
                                    <x-admin::attributes
                                        :custom-attributes="app('Webkul\Attribute\Repositories\AttributeRepository')->findWhere([
                                            'entity_type' => 'quotes',
                                            ['code', 'IN', ['shipping_address']],
                                        ])"
                                        :custom-validations="[
                                            'shipping_address' => [
                                                'max:100',
                                            ],
                                        ]"
                                        :entity="$quote"
                                    />
                                </div>
                            </div>
                        </div>
                    </section>

                    {!! view_render_event('admin.contacts.quotes.edit.address_information.after', ['quote' => $quote]) !!}

                    {!! view_render_event('admin.contacts.quotes.edit.quote_information.before', ['quote' => $quote]) !!}

                    <section
                        id="quote-items"
                        class="t-section"
                    >
                        <header class="t-section__head">
                            <h2 class="t-section__title">
                                @lang('admin::app.quotes.create.quote-items')
                            </h2>

                            <p class="t-section__desc">
                                @lang('admin::app.quotes.create.quote-item-info')
                            </p>
                        </header>

                        <x-sijilna-ui::island
                            name="quote-builder"
                            :config="$quoteBuilderConfig"
                        />
                    </section>

                    {!! view_render_event('admin.contacts.quotes.edit.quote_information.after', ['quote' => $quote]) !!}
                </div>

                {!! view_render_event('admin.contacts.quotes.edit.form_controls.after', ['quote' => $quote]) !!}
            </div>
        </div>
    </x-admin::form>

    {!! view_render_event('admin.contacts.quotes.edit.form_controls.after', ['quote' => $quote]) !!}

    @pushOnce('scripts')
        <script>
            (function () {
                const sync = (event) => {
                    const target = event.target;

                    if (! target || target.id !== 'shipping_address_same_as_billing') {
                        return;
                    }

                    const shipping = document.getElementById('quote-shipping-address');

                    if (shipping) {
                        shipping.hidden = Boolean(target.checked);
                    }
                };

                document.addEventListener('change', sync);

                document.addEventListener('DOMContentLoaded', () => {
                    const toggle = document.getElementById('shipping_address_same_as_billing');
                    const shipping = document.getElementById('quote-shipping-address');

                    if (toggle && shipping) {
                        shipping.hidden = Boolean(toggle.checked);
                    }
                }, { once: true });
            })();
        </script>
    @endPushOnce

    @pushOnce('styles')
        <style>
            html {
                scroll-behavior: smooth;
            }
        </style>
    @endPushOnce
</x-admin::layouts>
