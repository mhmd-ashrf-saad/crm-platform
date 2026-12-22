{!! view_render_event('admin.dashboard.index.revenue_by_types.before') !!}

<x-sijilna-ui::island
    name="dashboard-revenue-by-types"
    :config="\Sijilna\Ui\Support\DashboardConfig::widget('revenue-by-types', $startDate, $endDate)"
    class="t-widget-host"
    style="--si-widget-cols: 4; --si-widget-rows: 4;"
    data-widget="revenue-by-types"
>
    <x-admin::shimmer.dashboard.index.revenue-by-types />
</x-sijilna-ui::island>

{!! view_render_event('admin.dashboard.index.revenue_by_types.after') !!}
