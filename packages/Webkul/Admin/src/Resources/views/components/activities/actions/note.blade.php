@props([
    'entity' => null,
    'entityControlName' => null,
])

@php
    $prefix = 'admin.components.activities.actions.note';

    $config = [
        'kind' => 'note',
        'entity' => $entity,
        'entityControlName' => $entityControlName,
        'labels' => [
            'tile' => trans('admin::app.components.activities.actions.note.btn'),
            'title' => trans('admin::app.components.activities.actions.note.title'),
            'description' => trans('admin::app.components.activities.actions.note.comment'),
            'save' => trans('admin::app.components.activities.actions.note.save-btn'),
            'cancel' => trans('admin::app.components.activities.actions.cancel'),
        ],
        'routes' => [
            'store' => route('admin.activities.store'),
        ],
    ];
@endphp

<div class="t-activity-action">
    {!! view_render_event($prefix.'.create_btn.before') !!}

    {!! view_render_event($prefix.'.create_btn.after') !!}

    {!! view_render_event($prefix.'.before') !!}

    {!! view_render_event($prefix.'.form_controls.before') !!}
    {!! view_render_event($prefix.'.form_controls.modal.before') !!}
    {!! view_render_event($prefix.'.form_controls.modal.header.title.before') !!}
    {!! view_render_event($prefix.'.form_controls.modal.header.title.after') !!}
    {!! view_render_event($prefix.'.form_controls.modal.header.content.controls.before') !!}
    {!! view_render_event($prefix.'.form_controls.modal.header.content.controls.after') !!}
    {!! view_render_event($prefix.'.form_controls.modal.header.footer.save_button.before') !!}
    {!! view_render_event($prefix.'.form_controls.modal.header.footer.save_button.after') !!}
    {!! view_render_event($prefix.'.form_controls.modal.after') !!}
    {!! view_render_event($prefix.'.form_controls.after') !!}

    <x-sijilna-ui::island name="activity-action" :config="$config" />

    {!! view_render_event($prefix.'.after') !!}
</div>
