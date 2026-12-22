{!! view_render_event('admin.dashboard.index.revenue.after') !!}

<x-sijilna-ui::island
    name="dashboard-revenue-stats"
    :config="\Sijilna\Ui\Support\DashboardConfig::widget('revenue-stats', $startDate, $endDate)"
    class="t-widget-host"
    style="--si-widget-cols: 6; --si-widget-rows: 6;"
    data-widget="revenue-stats"
>
    <x-admin::shimmer.dashboard.index.revenue />
</x-sijilna-ui::island>

{!! view_render_event('admin.dashboard.index.revenue.after') !!}
