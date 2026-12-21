@props([
    'endpoint',
    'emailDetachEndpoint' => null,
    'activeType' => 'all',
    'types' => null,
    'extraTypes' => null,
])

{!! view_render_event('admin.components.activities.before') !!}

@php
    $activityTypes = $types ?: [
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

    $activityExtraTypes = $extraTypes ?: [];
    $activityInitialTab = request()->query('tab') ?? ($activeType ?: 'all');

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

    $activityLabels = [
        'tabs' => trans('admin::app.activities.index.title'),
        'loading' => trans('admin::app.activities.index.calendar.loading'),
        'emptyTitle' => trans('admin::app.components.activities.index.empty-placeholders.all.title'),
        'emptyDescription' => trans('admin::app.components.activities.index.empty-placeholders.all.description'),
        'empty' => trans('admin::app.components.activities.index.empty'),
        'markAsDone' => trans('admin::app.components.activities.index.mark-as-done'),
        'edit' => trans('admin::app.components.activities.index.edit'),
        'delete' => trans('admin::app.components.activities.index.delete'),
        'view' => trans('admin::app.components.activities.index.view'),
        'unlink' => trans('admin::app.components.activities.index.unlink'),
        'more' => trans('admin::app.mail.view.more'),
        'from' => trans('admin::app.components.activities.index.from'),
        'to' => trans('admin::app.components.activities.index.to'),
        'cc' => trans('admin::app.components.activities.index.cc'),
        'bcc' => trans('admin::app.components.activities.index.bcc'),
        'scheduledOn' => trans('admin::app.components.activities.index.scheduled-on'),
        'participants' => trans('admin::app.components.activities.index.participants'),
        'location' => trans('admin::app.components.activities.index.location'),
        'byUser' => trans('admin::app.components.activities.index.by-user', ['user' => ':user']),
        'bySystem' => trans('admin::app.components.activities.index.system'),
        'system' => trans('admin::app.components.activities.index.system'),
        'confirm' => trans('admin::app.components.modal.confirm.message'),
        'download' => trans('admin::app.mail.view.download'),
    ];

    $activityMarkers = [
        'contentBefore' => (string) view_render_event('admin.components.activities.content.before'),
        'contentAfter' => (string) view_render_event('admin.components.activities.content.after'),
        'typesBefore' => (string) view_render_event('admin.components.activities.content.types.before'),
        'typesAfter' => (string) view_render_event('admin.components.activities.content.types.after'),
        'listBefore' => (string) view_render_event('admin.components.activities.content.activity.list.before'),
        'listAfter' => (string) view_render_event('admin.components.activities.content.activity.list.after'),
        'itemBefore' => (string) view_render_event('admin.components.activities.content.activity.item.before'),
        'itemAfter' => (string) view_render_event('admin.components.activities.content.activity.item.after'),
        'iconBefore' => (string) view_render_event('admin.components.activities.content.activity.item.icon.before'),
        'iconAfter' => (string) view_render_event('admin.components.activities.content.activity.item.icon.after'),
        'detailsBefore' => (string) view_render_event('admin.components.activities.content.activity.item.details.before'),
        'detailsAfter' => (string) view_render_event('admin.components.activities.content.activity.item.details.after'),
        'titleBefore' => (string) view_render_event('admin.components.activities.content.activity.item.title.before'),
        'titleAfter' => (string) view_render_event('admin.components.activities.content.activity.item.title.after'),
        'descriptionBefore' => (string) view_render_event('admin.components.activities.content.activity.item.description.before'),
        'descriptionAfter' => (string) view_render_event('admin.components.activities.content.activity.item.description.after'),
        'attachmentsBefore' => (string) view_render_event('admin.components.activities.content.activity.item.attachments.before'),
        'attachmentsAfter' => (string) view_render_event('admin.components.activities.content.activity.item.attachments.after'),
        'timeBefore' => (string) view_render_event('admin.components.activities.content.activity.item.time_and_user.before'),
        'timeAfter' => (string) view_render_event('admin.components.activities.content.activity.item.time_and_user.after'),
        'moreBefore' => (string) view_render_event('admin.components.activities.content.activity.item.more_actions.before'),
        'moreAfter' => (string) view_render_event('admin.components.activities.content.activity.item.more_actions.after').(string) view_render_event('admin.components.activities.content.activity.item.more_actions.dropdown.after'),
        'toggleBefore' => (string) view_render_event('admin.components.activities.content.activity.item.more_actions.dropdown.toggle.before'),
        'toggleAfter' => (string) view_render_event('admin.components.activities.content.activity.item.more_actions.dropdown.toggle.after'),
        'menuBefore' => (string) view_render_event('admin.components.activities.content.activity.item.more_actions.dropdown.menu_item.before'),
        'menuAfter' => (string) view_render_event('admin.components.activities.content.activity.item.more_actions.dropdown.menu_item.after'),
    ];

    $activityConfig = [
        'endpoint' => $endpoint,
        'emailDetachEndpoint' => $emailDetachEndpoint,
        'activeType' => $activeType ?: 'all',
        'initialTab' => $activityInitialTab,
        'types' => $activityTypes,
        'extraTypes' => array_map(fn ($type) => ['name' => $type['name'], 'label' => $type['label']], $activityExtraTypes),
        'empty' => $emptyPlaceholders,
        'permissions' => [
            'edit' => bouncer()->hasPermission('activities.edit'),
            'delete' => bouncer()->hasPermission('activities.delete'),
            'mailView' => bouncer()->hasPermission('mail.view'),
        ],
        'labels' => $activityLabels,
        'markers' => $activityMarkers,
        'locale' => app()->getLocale(),
        'timezone' => config('app.timezone'),
        'csrf' => csrf_token(),
        'routes' => [
            'update' => route('admin.activities.update', ['id' => '__ID__']),
            'delete' => route('admin.activities.delete', ['id' => '__ID__']),
            'edit' => url('admin/activities/edit'),
        ],
        'downloadUrls' => [
            'mail' => route('admin.mail.attachment_download'),
            'activity' => rtrim(route('admin.activities.file_download', ['id' => '__ID__']), '__ID__'),
        ],
    ];
@endphp

<div class="t-record-activities" data-activity-timeline data-timeline-active="{{ $activityInitialTab }}">
    <x-sijilna-ui::island
        name="activity-timeline"
        :config="$activityConfig"
    />

    @if (! empty($activityExtraTypes))
        <div class="t-timeline__extra">
            {!! view_render_event('admin.components.activities.content.activity.extra_types.before') !!}

            @foreach ($activityExtraTypes as $activityExtraType)
                <div
                    data-activity-panel="{{ $activityExtraType['name'] }}"
                    @if ($activityInitialTab !== $activityExtraType['name']) hidden @endif
                >
                    @if (isset(${$activityExtraType['name']}))
                        {{ ${$activityExtraType['name']} }}
                    @endif
                </div>
            @endforeach

            {!! view_render_event('admin.components.activities.content.activity.extra_types.after') !!}
        </div>
    @endif
</div>

{!! view_render_event('admin.components.activities.after') !!}
