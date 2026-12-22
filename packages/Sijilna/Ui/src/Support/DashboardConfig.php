<?php

namespace Sijilna\Ui\Support;

use Carbon\CarbonInterface;

/**
 * Per-widget config for the dashboard islands (blueprint §B.6): labels and
 * routes come from trans()/route() here so no SFC carries a translated string.
 */
class DashboardConfig
{
    public static function widget(string $type, ?CarbonInterface $startDate = null, ?CarbonInterface $endDate = null): array
    {
        return [
            'widget' => $type,
            'statsUrl' => route('admin.dashboard.stats'),
            'filters' => [
                'start' => $startDate?->format('Y-m-d') ?? '',
                'end' => $endDate?->format('Y-m-d') ?? '',
            ],
            'trend' => [
                'up' => trans('admin::app.dashboard.index.trend.up'),
                'down' => trans('admin::app.dashboard.index.trend.down'),
            ],
            'links' => self::links($type),
            'labels' => self::labels($type),
        ];
    }

    private static function links(string $type): array
    {
        $k = 'admin::app.dashboard.index.';

        return match ($type) {
            'top-persons' => [
                'record' => route('admin.contacts.persons.view', ':id'),
                'index' => route('admin.contacts.persons.index'),
                'action' => trans($k.'actions.view-persons'),
            ],
            'top-selling-products' => [
                'record' => route('admin.products.view', ':id'),
                'index' => route('admin.products.index'),
                'action' => trans($k.'actions.view-products'),
            ],
            'over-all' => [
                'record' => '',
                'index' => '',
                'action' => '',
            ],
            default => [
                'record' => '',
                'index' => route('admin.leads.index'),
                'action' => trans($k.'actions.view-leads'),
            ],
        };
    }

    private static function labels(string $type): array
    {
        $k = 'admin::app.dashboard.index.';

        $error = [
            'errorTitle' => trans($k.'load-error'),
            'errorInfo' => trans($k.'load-error-info'),
            'retry' => trans($k.'retry'),
        ];

        return match ($type) {
            'over-all' => array_merge($error, [
                'title' => trans($k.'pdf.overview'),
                'metrics' => [
                    ['key' => 'average_lead_value', 'label' => trans($k.'over-all.average-lead-value'), 'format' => 'formatted'],
                    ['key' => 'total_leads', 'label' => trans($k.'over-all.total-leads'), 'format' => 'number'],
                    ['key' => 'average_leads_per_day', 'label' => trans($k.'over-all.average-leads-per-day'), 'format' => 'decimal'],
                    ['key' => 'total_quotations', 'label' => trans($k.'over-all.total-quotations'), 'format' => 'number'],
                    ['key' => 'total_persons', 'label' => trans($k.'over-all.total-persons'), 'format' => 'number'],
                    ['key' => 'total_organizations', 'label' => trans($k.'over-all.total-organizations'), 'format' => 'number'],
                ],
            ]),
            'revenue-stats' => array_merge($error, [
                'title' => trans($k.'pdf.revenue'),
                'won' => trans($k.'revenue.won-revenue'),
                'lost' => trans($k.'revenue.lost-revenue'),
                'emptyTitle' => trans($k.'revenue.empty-title'),
                'emptyInfo' => trans($k.'revenue.empty-info'),
                'tableColumns' => [trans($k.'pdf.metric'), trans($k.'pdf.current')],
            ]),
            'total-leads' => array_merge($error, [
                'title' => trans($k.'total-leads.title'),
                'series' => [
                    'all' => trans($k.'total-leads.total'),
                    'won' => trans($k.'total-leads.won'),
                    'lost' => trans($k.'total-leads.lost'),
                ],
                'emptyTitle' => trans($k.'total-leads.empty-title'),
                'emptyInfo' => trans($k.'total-leads.empty-info'),
                'tableColumns' => [
                    trans($k.'pdf.date'),
                    trans($k.'total-leads.total'),
                    trans($k.'total-leads.won'),
                    trans($k.'total-leads.lost'),
                ],
            ]),
            'top-persons' => array_merge($error, [
                'title' => trans($k.'top-persons.title'),
                'emptyTitle' => trans($k.'top-persons.empty-title'),
                'emptyInfo' => trans($k.'top-persons.empty-info'),
                'tableColumns' => [trans($k.'pdf.person'), trans($k.'pdf.revenue')],
            ]),
            'top-selling-products' => array_merge($error, [
                'title' => trans($k.'top-selling-products.title'),
                'emptyTitle' => trans($k.'top-selling-products.empty-title'),
                'emptyInfo' => trans($k.'top-selling-products.empty-info'),
                'tableColumns' => [
                    trans($k.'pdf.product'),
                    trans($k.'pdf.price'),
                    trans($k.'pdf.revenue'),
                ],
            ]),
            'revenue-by-sources' => array_merge($error, [
                'title' => trans($k.'revenue-by-sources.title'),
                'emptyTitle' => trans($k.'revenue-by-sources.empty-title'),
                'emptyInfo' => trans($k.'revenue-by-sources.empty-info'),
                'tableColumns' => [trans($k.'pdf.source'), trans($k.'pdf.revenue')],
            ]),
            'revenue-by-types' => array_merge($error, [
                'title' => trans($k.'revenue-by-types.title'),
                'emptyTitle' => trans($k.'revenue-by-types.empty-title'),
                'emptyInfo' => trans($k.'revenue-by-types.empty-info'),
                'tableColumns' => [trans($k.'pdf.type'), trans($k.'pdf.revenue')],
            ]),
            'open-leads-by-states' => array_merge($error, [
                'title' => trans($k.'open-leads-by-states.title'),
                'emptyTitle' => trans($k.'open-leads-by-states.empty-title'),
                'emptyInfo' => trans($k.'open-leads-by-states.empty-info'),
                'tableColumns' => [trans($k.'pdf.stage'), trans($k.'pdf.total')],
            ]),
        };
    }
}
