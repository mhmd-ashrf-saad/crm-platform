<x-admin::layouts>
    <x-slot:title>
        {{ menu()->getLabel('activities', 'admin::app.activities.index.title') }}
    </x-slot>

    @php
        $activitiesView = request('view-type') === 'calendar' ? 'calendar' : 'table';
        $tableUrl = route('admin.activities.index', array_merge(request()->query(), ['view-type' => 'table']));
        $calendarUrl = route('admin.activities.index', array_merge(request()->query(), ['view-type' => 'calendar']));
    @endphp

    {!! view_render_event('admin.activities.index.activities.before') !!}

    <header class="t-page-header t-activities-header">
        <div class="t-page-header__copy">
            <x-admin::breadcrumbs name="activities" />

            <h1 class="t-page-header__title">
                {{ menu()->getLabel('activities', 'admin::app.activities.index.title') }}
            </h1>
        </div>

        <div class="t-page-header__actions">
            {!! view_render_event('admin.activities.index.toggle_view.before') !!}

            <div
                class="t-activities-header__views"
                role="group"
                aria-label="@lang('admin::app.activities.index.title')"
            >
                <a
                    href="{{ $tableUrl }}"
                    class="t-activities-header__view {{ $activitiesView === 'table' ? 't-activities-header__view--active' : '' }}"
                    aria-current="{{ $activitiesView === 'table' ? 'page' : 'false' }}"
                >
                    @lang('admin::app.activities.index.view-table')
                </a>

                <a
                    href="{{ $calendarUrl }}"
                    class="t-activities-header__view {{ $activitiesView === 'calendar' ? 't-activities-header__view--active' : '' }}"
                    aria-current="{{ $activitiesView === 'calendar' ? 'page' : 'false' }}"
                >
                    @lang('admin::app.activities.index.view-calendar')
                </a>
            </div>

            {!! view_render_event('admin.activities.index.toggle_view.after') !!}
        </div>
    </header>

    {!! view_render_event('admin.activities.index.activities.after') !!}

    <div class="mt-3.5">
        @if ($activitiesView === 'calendar')
            {!! view_render_event('admin.activities.index.vue_calender.before') !!}

            @php
                $calendarConfig = [
                    'src' => route('admin.activities.get'),
                    'updateUrl' => route('admin.activities.update', ['id' => ':id']),
                    'csrf' => csrf_token(),
                    'locale' => app()->getLocale(),
                    'dir' => in_array(app()->getLocale(), ['ar', 'fa'], true) ? 'rtl' : 'ltr',
                    'labels' => [
                        'label' => trans('admin::app.activities.index.calendar.label'),
                        'today' => trans('admin::app.activities.index.calendar.today'),
                        'previous' => trans('admin::app.activities.index.calendar.previous'),
                        'next' => trans('admin::app.activities.index.calendar.next'),
                        'day' => trans('admin::app.activities.index.calendar.day'),
                        'week' => trans('admin::app.activities.index.calendar.week'),
                        'month' => trans('admin::app.activities.index.calendar.month'),
                        'views' => trans('admin::app.activities.index.calendar.views'),
                        'empty' => trans('admin::app.activities.index.calendar.empty'),
                        'loading' => trans('admin::app.activities.index.calendar.loading'),
                        'dragStart' => trans('admin::app.activities.index.calendar.drag-start'),
                        'dragEnd' => trans('admin::app.activities.index.calendar.drag-end'),
                        'updated' => trans('admin::app.activities.index.calendar.updated'),
                    ],
                ];
            @endphp

            <x-sijilna-ui::island
                name="activity-calendar"
                :config="$calendarConfig"
            />

            {!! view_render_event('admin.activities.index.vue_calender.after') !!}
        @else
            {!! view_render_event('admin.activities.index.datagrid.before') !!}

            <x-admin::datagrid
                :src="route('admin.activities.get')"
                :is-multi-row="true"
                :default-columns="['title', 'type', 'lead_title', 'schedule_from', 'is_done']"
            />

            {!! view_render_event('admin.activities.index.datagrid.after') !!}
        @endif
    </div>
</x-admin::layouts>
