{!! view_render_event('admin.dashboard.index.top_persons.before') !!}

<x-sijilna-ui::island
    name="dashboard-top-persons"
    :config="\Sijilna\Ui\Support\DashboardConfig::widget('top-persons', $startDate, $endDate)"
    class="t-widget-host"
    style="--si-widget-cols: 6; --si-widget-rows: 6;"
    data-widget="top-persons"
>
    <x-admin::shimmer.dashboard.index.top-persons />
</x-sijilna-ui::island>

{!! view_render_event('admin.dashboard.index.top_persons.after') !!}
