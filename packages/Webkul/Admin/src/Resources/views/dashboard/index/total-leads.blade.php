{!! view_render_event('admin.dashboard.index.total_leads.before') !!}

<x-sijilna-ui::island
    name="dashboard-total-leads"
    :config="\Sijilna\Ui\Support\DashboardConfig::widget('total-leads', $startDate, $endDate)"
    class="t-widget-host"
    style="--si-widget-cols: 6; --si-widget-rows: 6;"
    data-widget="total-leads"
>
    <x-admin::shimmer.dashboard.index.total-leads />
</x-sijilna-ui::island>

{!! view_render_event('admin.dashboard.index.total_leads.after') !!}
