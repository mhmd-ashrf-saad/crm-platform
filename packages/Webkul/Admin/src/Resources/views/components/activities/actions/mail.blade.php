@props([
    'entity' => null,
    'emails' => [],
    'entityControlName' => null,
])

@php
    $prefix = 'admin.components.activities.actions.mail';

    $config = [
        'kind' => 'mail',
        'entity' => $entity,
        'entityControlName' => $entityControlName,
        'emails' => array_values($emails ?? []),
        'labels' => [
            'tile' => trans('admin::app.components.activities.actions.mail.btn'),
            'title' => trans('admin::app.components.activities.actions.mail.title'),
            'to' => trans('admin::app.components.activities.actions.mail.to'),
            'enterEmail' => trans('admin::app.components.activities.actions.mail.enter-emails'),
            'cc' => trans('admin::app.components.activities.actions.mail.cc'),
            'bcc' => trans('admin::app.components.activities.actions.mail.bcc'),
            'subject' => trans('admin::app.components.activities.actions.mail.subject'),
            'message' => trans('admin::app.components.activities.actions.mail.message'),
            'attachments' => trans('admin::app.components.activities.actions.mail.btn'),
            'removeEmail' => trans('admin::app.components.activities.actions.cancel'),
            'save' => trans('admin::app.components.activities.actions.mail.send-btn'),
            'cancel' => trans('admin::app.components.activities.actions.cancel'),
        ],
        'routes' => [
            'store' => route('admin.activities.store'),
            'mailStore' => route('admin.leads.emails.store', '__LEAD_ID__'),
        ],
    ];
@endphp

<div class="t-activity-action">
    {!! view_render_event($prefix.'.create_btn.before') !!}

    {!! view_render_event($prefix.'.create_btn.after') !!}

    {!! view_render_event($prefix.'.before') !!}

    {!! view_render_event($prefix.'.form_controls.before') !!}
    {!! view_render_event($prefix.'.form_controls.modal.before') !!}
    {!! view_render_event($prefix.'.form_controls.modal.header.before') !!}
    {!! view_render_event($prefix.'.form_controls.modal.header.before') !!}
    {!! view_render_event($prefix.'.form_controls.modal.content.controls.before') !!}
    {!! view_render_event($prefix.'.form_controls.modal.content.controls.after') !!}
    {!! view_render_event($prefix.'.form_controls.modal.footer.save_button.before') !!}
    {!! view_render_event($prefix.'.form_controls.modal.footer.save_button.after') !!}
    {!! view_render_event($prefix.'.form_controls.modal.after') !!}
    {!! view_render_event($prefix.'.form_controls.after') !!}

    <x-sijilna-ui::island name="activity-action" :config="$config" />

    {!! view_render_event($prefix.'.after') !!}
</div>
