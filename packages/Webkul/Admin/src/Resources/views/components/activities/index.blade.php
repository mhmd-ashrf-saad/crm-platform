@props([
    'endpoint',
    'emailDetachEndpoint' => null,
    'activeType' => 'all',
    'types' => null,
    'extraTypes' => null,
])

@php
    $defaultTypes = [
        ['name' => 'all', 'label' => trans('admin::app.components.activities.index.all')],
        ['name' => 'planned', 'label' => trans('admin::app.components.activities.index.planned')],
        ['name' => 'note', 'label' => trans('admin::app.components.activities.index.notes')],
        ['name' => 'call', 'label' => trans('admin::app.components.activities.index.calls')],
        ['name' => 'meeting', 'label' => trans('admin::app.components.activities.index.meetings')],
        ['name' => 'lunch', 'label' => trans('admin::app.components.activities.index.lunches')],
        ['name' => 'file', 'label' => trans('admin::app.components.activities.index.files')],
        ['name' => 'email', 'label' => trans('admin::app.components.activities.index.emails')],
        ['name' => 'system', 'label' => trans('admin::app.components.activities.index.change-log')],
    ];

    $resolvedTypes = $types ?: $defaultTypes;
    $resolvedExtraTypes = $extraTypes ?? [];

    $emptyKeys = [
        'all' => 'all',
        'planned' => 'planned',
        'note' => 'notes',
        'call' => 'calls',
        'meeting' => 'meetings',
        'lunch' => 'lunches',
        'file' => 'files',
        'email' => 'emails',
        'system' => 'system',
    ];

    $emptyPlaceholders = [];

    foreach ($emptyKeys as $name => $key) {
        $emptyPlaceholders[$name] = [
            'title' => trans('admin::app.components.activities.index.empty-placeholders.'.$key.'.title'),
            'description' => trans('admin::app.components.activities.index.empty-placeholders.'.$key.'.description'),
        ];
    }

    $config = [
        'endpoint' => $endpoint,
        'emailDetachEndpoint' => $emailDetachEndpoint,
        'activeType' => $activeType,
        'types' => $resolvedTypes,
        'extraTypes' => $resolvedExtraTypes,
        'empty' => $emptyPlaceholders,
        'labels' => [
            'tabs' => trans('admin::app.components.activities.index.all'),
            'loading' => trans('admin::app.components.activities.index.loading'),
            'loadMore' => trans('admin::app.components.activities.index.load-more'),
            'timeline' => [
                'byUser' => trans('admin::app.components.activities.index.by-user'),
                'system' => trans('admin::app.components.activities.index.system'),
                'from' => trans('admin::app.components.activities.index.from'),
                'to' => trans('admin::app.components.activities.index.to'),
                'cc' => trans('admin::app.components.activities.index.cc'),
                'bcc' => trans('admin::app.components.activities.index.bcc'),
                'location' => trans('admin::app.components.activities.index.location'),
                'participants' => trans('admin::app.components.activities.index.participants'),
                'scheduledOn' => trans('admin::app.components.activities.index.scheduled-on'),
                'markAsDone' => trans('admin::app.components.activities.index.mark-as-done'),
                'edit' => trans('admin::app.components.activities.index.edit'),
                'delete' => trans('admin::app.components.activities.index.delete'),
                'view' => trans('admin::app.components.activities.index.view'),
                'unlink' => trans('admin::app.components.activities.index.unlink'),
                'empty' => trans('admin::app.components.activities.index.empty'),
            ],
        ],
        'permissions' => [
            'edit' => bouncer()->hasPermission('activities.edit'),
            'delete' => bouncer()->hasPermission('activities.delete'),
            'mailView' => bouncer()->hasPermission('mail.view'),
        ],
        'routes' => [
            'activityUpdate' => route('admin.activities.update', '__ACTIVITY_ID__'),
            'activityDelete' => route('admin.activities.delete', '__ACTIVITY_ID__'),
            'activityEdit' => route('admin.activities.edit', '__ACTIVITY_ID__'),
            'fileDownload' => route('admin.activities.file_download', '__FILE_ID__'),
            'mailAttachmentDownload' => route('admin.mail.attachment_download', '__FILE_ID__'),
            'mailView' => route('admin.mail.view', ['route' => '__FOLDER__', 'id' => '__MAIL_ID__']),
        ],
    ];
@endphp

{!! view_render_event('admin.components.activities.before') !!}

<div class="t-record-activities" data-timeline-active="{{ $activeType }}">
    {!! view_render_event('admin.components.activities.content.before') !!}

    {!! view_render_event('admin.components.activities.content.types.before') !!}
    {!! view_render_event('admin.components.activities.content.types.after') !!}

    {!! view_render_event('admin.components.activities.content.activity.list.before') !!}
    {!! view_render_event('admin.components.activities.content.activity.item.before') !!}
    {!! view_render_event('admin.components.activities.content.activity.item.icon.before') !!}
    {!! view_render_event('admin.components.activities.content.activity.item.icon.after') !!}
    {!! view_render_event('admin.components.activities.content.activity.item.details.before') !!}
    {!! view_render_event('admin.components.activities.content.activity.item.title.before') !!}
    {!! view_render_event('admin.components.activities.content.activity.item.title.after') !!}
    {!! view_render_event('admin.components.activities.content.activity.item.description.before') !!}
    {!! view_render_event('admin.components.activities.content.activity.item.description.after') !!}
    {!! view_render_event('admin.components.activities.content.activity.item.attachments.before') !!}
    {!! view_render_event('admin.components.activities.content.activity.item.attachments.after') !!}
    {!! view_render_event('admin.components.activities.content.activity.item.time_and_user.before') !!}
    {!! view_render_event('admin.components.activities.content.activity.item.time_and_user.after') !!}
    {!! view_render_event('admin.components.activities.content.activity.item.more_actions.before') !!}
    {!! view_render_event('admin.components.activities.content.activity.item.more_actions.dropdown.after') !!}
    {!! view_render_event('admin.components.activities.content.activity.item.more_actions.dropdown.toggle.before') !!}
    {!! view_render_event('admin.components.activities.content.activity.item.more_actions.dropdown.toggle.after') !!}
    {!! view_render_event('admin.components.activities.content.activity.item.more_actions.dropdown.menu_item.before') !!}
    {!! view_render_event('admin.components.activities.content.activity.item.more_actions.dropdown.menu_item.after') !!}
    {!! view_render_event('admin.components.activities.content.activity.item.more_actions.dropdown.after') !!}
    {!! view_render_event('admin.components.activities.content.activity.item.more_actions.after') !!}
    {!! view_render_event('admin.components.activities.content.activity.item.details.after') !!}
    {!! view_render_event('admin.components.activities.content.activity.item.after') !!}
    {!! view_render_event('admin.components.activities.content.activity.list.after') !!}

    <x-sijilna-ui::island name="record-timeline" :config="$config" />

    @foreach ($resolvedExtraTypes as $type)
        {!! view_render_event('admin.components.activities.content.activity.extra_types.before') !!}

        <div data-timeline-panel="{{ $type['name'] }}" @if ($activeType !== $type['name']) hidden @endif>
            {{ ${$type['name']} ?? '' }}
        </div>

        {!! view_render_event('admin.components.activities.content.activity.extra_types.after') !!}
    @endforeach

    {!! view_render_event('admin.components.activities.content.after') !!}
</div>

{!! view_render_event('admin.components.activities.after') !!}
