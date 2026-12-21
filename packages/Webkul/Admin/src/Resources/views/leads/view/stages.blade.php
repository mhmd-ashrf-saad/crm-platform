{!! view_render_event('admin.leads.view.stages.before', ['lead' => $lead]) !!}

@php
    $stagesConfig = [
        'stages' => $lead->pipeline->stages->map(fn ($stage) => [
            'id' => $stage->id,
            'code' => $stage->code,
            'name' => $stage->name,
            'sort_order' => $stage->sort_order,
        ])->values()->all(),
        'currentStage' => [
            'id' => $lead->stage->id,
            'code' => $lead->stage->code,
            'name' => $lead->stage->name,
            'sort_order' => $lead->stage->sort_order,
        ],
        'updateUrl' => route('admin.leads.stage.update', $lead->id),
        'leadValue' => $lead->lead_value,
        'labels' => [
            'stages' => trans('admin::app.leads.view.stages.title'),
            'needMoreInfo' => trans('admin::app.leads.view.stages.need-more-info'),
            'wonValue' => trans('admin::app.leads.view.stages.won-value'),
            'lostReason' => trans('admin::app.leads.view.stages.lost-reason'),
            'closedAt' => trans('admin::app.leads.view.stages.closed-at'),
            'save' => trans('admin::app.leads.view.stages.save-btn'),
            'cancel' => trans('admin::app.leads.view.persons.cancel-btn'),
        ],
    ];
@endphp

<div class="t-record-stages">
    {!! view_render_event('admin.leads.view.stages.items.before', ['lead' => $lead]) !!}
    {!! view_render_event('admin.leads.view.stages.items.after', ['lead' => $lead]) !!}
    {!! view_render_event('admin.leads.view.stages.items.dropdown.before', ['lead' => $lead]) !!}
    {!! view_render_event('admin.leads.view.stages.items.dropdown.toggle.before', ['lead' => $lead]) !!}
    {!! view_render_event('admin.leads.view.stages.items.dropdown.toggle.after', ['lead' => $lead]) !!}
    {!! view_render_event('admin.leads.view.stages.items.dropdown.menu_item.before', ['lead' => $lead]) !!}
    {!! view_render_event('admin.leads.view.stages.items.dropdown.menu_item.after', ['lead' => $lead]) !!}
    {!! view_render_event('admin.leads.view.stages.items.dropdown.after', ['lead' => $lead]) !!}
    {!! view_render_event('admin.leads.view.stages.form_controls.before', ['lead' => $lead]) !!}
    {!! view_render_event('admin.leads.view.stages.form_controls.modal.before', ['lead' => $lead]) !!}
    {!! view_render_event('admin.leads.view.stages.form_controls.modal.header.before', ['lead' => $lead]) !!}
    {!! view_render_event('admin.leads.view.stages.form_controls.modal.header.after', ['lead' => $lead]) !!}
    {!! view_render_event('admin.leads.view.stages.form_controls.modal.content.before', ['lead' => $lead]) !!}
    {!! view_render_event('admin.leads.view.stages.form_controls.modal.content.after', ['lead' => $lead]) !!}
    {!! view_render_event('admin.leads.view.stages.form_controls.modal.footer.before', ['lead' => $lead]) !!}
    {!! view_render_event('admin.leads.view.stages.form_controls.modal.footer.after', ['lead' => $lead]) !!}
    {!! view_render_event('admin.leads.view.stages.form_controls.modal.after', ['lead' => $lead]) !!}
    {!! view_render_event('admin.leads.view.stages.form_controls.after', ['lead' => $lead]) !!}

    <x-sijilna-ui::island name="record-stages" :config="$stagesConfig" />
</div>

{!! view_render_event('admin.leads.view.stages.after', ['lead' => $lead]) !!}
