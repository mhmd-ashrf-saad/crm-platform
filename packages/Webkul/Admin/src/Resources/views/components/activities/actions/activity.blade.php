@props([
    'entity' => null,
    'entityControlName' => null,
])

@php
    $prefix = 'admin.components.activities.actions.activity';

    $config = [
        'kind' => 'activity',
        'entity' => $entity,
        'entityControlName' => $entityControlName,
        'labels' => [
            'tile' => trans('admin::app.components.activities.actions.activity.btn'),
            'title' => trans('admin::app.components.activities.actions.activity.title'),
            'titleLabel' => trans('admin::app.components.activities.actions.activity.title-control'),
            'description' => trans('admin::app.components.activities.actions.activity.description'),
            'type' => trans('admin::app.components.activities.actions.activity.title-control'),
            'call' => trans('admin::app.components.activities.actions.activity.call'),
            'meeting' => trans('admin::app.components.activities.actions.activity.meeting'),
            'lunch' => trans('admin::app.components.activities.actions.activity.lunch'),
            'participants' => trans('admin::app.components.activities.actions.activity.participants.title'),
            'searchParticipants' => trans('admin::app.components.activities.actions.activity.participants.placeholder'),
            'users' => trans('admin::app.components.activities.actions.activity.participants.users'),
            'persons' => trans('admin::app.components.activities.actions.activity.participants.persons'),
            'removeParticipant' => trans('admin::app.components.activities.actions.cancel'),
            'scheduleFrom' => trans('admin::app.components.activities.actions.activity.schedule-from'),
            'scheduleTo' => trans('admin::app.components.activities.actions.activity.schedule-to'),
            'location' => trans('admin::app.components.activities.actions.activity.location'),
            'save' => trans('admin::app.components.activities.actions.activity.save-btn'),
            'cancel' => trans('admin::app.components.activities.actions.cancel'),
        ],
        'routes' => [
            'store' => route('admin.activities.store'),
            'usersSearch' => route('admin.settings.users.search'),
            'personsSearch' => route('admin.contacts.persons.search'),
        ],
    ];
@endphp

<div class="t-activity-action">
    {!! view_render_event($prefix.'.create_btn.before') !!}

    {!! view_render_event($prefix.'.create_btn.after') !!}

    {!! view_render_event($prefix.'.before') !!}

    {!! view_render_event($prefix.'.form_controls.before') !!}
    {!! view_render_event($prefix.'.form_controls.modal.before') !!}
    {!! view_render_event($prefix.'.form_controls.modal.header.dropdown.before') !!}
    {!! view_render_event($prefix.'.form_controls.modal.header.dropdown.menu_item.before') !!}
    {!! view_render_event($prefix.'.form_controls.modal.header.dropdown.menu_item.after') !!}
    {!! view_render_event($prefix.'.form_controls.modal.header.dropdown.after') !!}
    {!! view_render_event($prefix.'.form_controls.modal.content.controls.before') !!}
    {!! view_render_event($prefix.'.form_controls.modal.content.controls.after') !!}
    {!! view_render_event($prefix.'.form_controls.modal.footer.save_button.before') !!}
    {!! view_render_event($prefix.'.form_controls.modal.footer.save_button.after') !!}
    {!! view_render_event($prefix.'.form_controls.modal.after') !!}
    {!! view_render_event($prefix.'.form_controls.after') !!}

    <x-sijilna-ui::island name="activity-action" :config="$config" />

    {!! view_render_event($prefix.'.after') !!}
</div>
