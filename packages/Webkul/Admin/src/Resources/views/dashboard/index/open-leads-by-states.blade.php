{!! view_render_event('admin.dashboard.index.open_leads_by_states.before') !!}

<x-sijilna-ui::island
    name="dashboard-open-leads-by-states"
    :config="\Sijilna\Ui\Support\DashboardConfig::widget('open-leads-by-states', $startDate, $endDate)"
    class="t-widget-host"
    style="--si-widget-cols: 4; --si-widget-rows: 4;"
    data-widget="open-leads-by-states"
>
    <x-admin::shimmer.dashboard.index.open-leads-by-states />
</x-sijilna-ui::island>

{!! view_render_event('admin.dashboard.index.open_leads_by_states.after') !!}
