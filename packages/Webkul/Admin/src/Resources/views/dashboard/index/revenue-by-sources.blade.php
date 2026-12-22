{!! view_render_event('admin.dashboard.index.revenue_by_sources.before') !!}

<x-sijilna-ui::island
    name="dashboard-revenue-by-sources"
    :config="\Sijilna\Ui\Support\DashboardConfig::widget('revenue-by-sources', $startDate, $endDate)"
    class="t-widget-host"
    style="--si-widget-cols: 4; --si-widget-rows: 4;"
    data-widget="revenue-by-sources"
>
    <x-admin::shimmer.dashboard.index.revenue-by-sources />
</x-sijilna-ui::island>

{!! view_render_event('admin.dashboard.index.revenue_by_sources.after') !!}
