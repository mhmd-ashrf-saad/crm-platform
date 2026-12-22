{!! view_render_event('admin.dashboard.index.top_selling_proudcts.before') !!}

<x-sijilna-ui::island
    name="dashboard-top-selling-products"
    :config="\Sijilna\Ui\Support\DashboardConfig::widget('top-selling-products', $startDate, $endDate)"
    class="t-widget-host"
    style="--si-widget-cols: 6; --si-widget-rows: 6;"
    data-widget="top-selling-products"
>
    <x-admin::shimmer.dashboard.index.top-selling-products />
</x-sijilna-ui::island>

{!! view_render_event('admin.dashboard.index.top_selling_proudcts.after') !!}
