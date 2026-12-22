{!! view_render_event('admin.dashboard.index.over_all.before') !!}

<x-sijilna-ui::island
    name="dashboard-over-all"
    :config="\Sijilna\Ui\Support\DashboardConfig::widget('over-all', $startDate, $endDate)"
    class="t-widget-host t-widget-host--kpi"
    data-widget="over-all"
>
    <x-admin::shimmer.dashboard.index.over-all />
</x-sijilna-ui::island>

{!! view_render_event('admin.dashboard.index.over_all.after') !!}
