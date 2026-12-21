{!! view_render_event('admin.leads.view.quotes.before', ['lead' => $lead]) !!}

@if (bouncer()->hasPermission('quotes'))
    @php
        $leadQuoteCurrency = [
            'code' => config('app.currency'),
            'symbol' => core()->currencySymbol(config('app.currency')),
        ];

        $leadQuoteRows = $lead->quotes()->with(['person', 'user'])->get()->map(fn ($quote) => [
            'id' => $quote->id,
            'subject' => $quote->subject,
            'expired_at' => $quote->expired_at ? \Illuminate\Support\Carbon::parse($quote->expired_at)->format('Y-m-d') : '',
            'sub_total' => $quote->sub_total,
            'discount_amount' => $quote->discount_amount,
            'tax_amount' => $quote->tax_amount,
            'adjustment_amount' => $quote->adjustment_amount,
            'grand_total' => $quote->grand_total,
        ])->values()->all();

        $leadQuoteConfig = [
            'quotes' => $leadQuoteRows,
            'routes' => [
                'mail' => route('admin.leads.quotes.mail', ['quote_id' => '__ID__']),
                'delete' => route('admin.leads.quotes.delete', ['quote_id' => '__ID__']),
                'edit' => route('admin.quotes.edit').'/__ID__',
                'editQuery' => '?from=lead&lead_id='.$lead->id,
                'print' => route('admin.quotes.print').'/__ID__',
                'create' => route('admin.quotes.create', $lead->id).'?from=lead',
            ],
            'labels' => [
                'id' => trans('admin::app.leads.view.quotes.id'),
                'subject' => trans('admin::app.leads.view.quotes.subject'),
                'expiredAt' => trans('admin::app.leads.view.quotes.expired-at'),
                'subTotal' => trans('admin::app.leads.view.quotes.sub-total'),
                'discount' => trans('admin::app.leads.view.quotes.discount'),
                'tax' => trans('admin::app.leads.view.quotes.tax'),
                'adjustment' => trans('admin::app.leads.view.quotes.adjustment'),
                'grandTotal' => trans('admin::app.leads.view.quotes.grand-total'),
                'actions' => trans('admin::app.quotes.create.action'),
                'mail' => trans('admin::app.leads.view.quotes.mail'),
                'edit' => trans('admin::app.leads.view.quotes.edit'),
                'download' => trans('admin::app.leads.view.quotes.download'),
                'delete' => trans('admin::app.leads.view.quotes.delete'),
                'add' => trans('admin::app.leads.view.quotes.add-btn'),
                'emptyTitle' => trans('admin::app.leads.view.quotes.empty-title'),
                'emptyInfo' => trans('admin::app.leads.view.quotes.empty-info'),
                'deleted' => trans('admin::app.leads.view.quotes.destroy-success'),
                'deleteFailed' => trans('admin::app.leads.view.quotes.quote-not-found'),
                'mailSent' => trans('admin::app.mail.create-success'),
                'mailFailed' => trans('admin::app.leads.view.quotes.mail-send-failed'),
            ],
            'permissions' => [
                'mail' => bouncer()->hasPermission('quotes.mail'),
                'edit' => bouncer()->hasPermission('quotes.edit'),
                'print' => bouncer()->hasPermission('quotes.print'),
                'delete' => bouncer()->hasPermission('quotes.delete'),
            ],
            'currency' => $leadQuoteCurrency,
            'csrf' => csrf_token(),
        ];
    @endphp

    @push('scripts')
        <script type="application/json" data-island-config="lead-quotes">{!! json_encode($leadQuoteConfig, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
    @endpush

    <div class="p-3">
        <x-sijilna-ui::island
            name="lead-quotes"
            :config="$leadQuoteConfig"
            :assets="false"
        />
    </div>
@endif

{!! view_render_event('admin.leads.view.quotes.after', ['lead' => $lead]) !!}
