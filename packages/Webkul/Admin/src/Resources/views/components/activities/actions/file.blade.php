@props([
    'entity' => null,
    'entityControlName' => null,
])

@php
    $prefix = 'admin.components.activities.actions.file';

    $config = [
        'kind' => 'file',
        'entity' => $entity,
        'entityControlName' => $entityControlName,
        'labels' => [
            'tile' => trans('admin::app.components.activities.actions.file.btn'),
            'title' => trans('admin::app.components.activities.actions.file.title'),
            'titleLabel' => trans('admin::app.components.activities.actions.file.title-control'),
            'description' => trans('admin::app.components.activities.actions.file.description'),
            'name' => trans('admin::app.components.activities.actions.file.name'),
            'file' => trans('admin::app.components.activities.actions.file.file'),
            'save' => trans('admin::app.components.activities.actions.file.save-btn'),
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
    {!! view_render_event($prefix.'.form_controls.modal.content.controls.before') !!}
    {!! view_render_event($prefix.'.form_controls.modal.content.controls.after') !!}
    {!! view_render_event($prefix.'.form_controls.modal.footer.save_buton.before') !!}
    {!! view_render_event($prefix.'.form_controls.modal.footer.save_buton.after') !!}
    {!! view_render_event($prefix.'.form_controls.modal.after') !!}
    {!! view_render_event($prefix.'.form_controls.after') !!}

    <x-sijilna-ui::island name="activity-action" :config="$config" />

    {!! view_render_event($prefix.'.after') !!}
</div>
