<x-admin::layouts>
    <x-slot:title>
        @lang('admin::app.leads.view.title', ['title' => strip_tags($lead->title)])
    </x-slot>

    @php
        $days = $lead->rotten_days ?? 0;

        $tagsConfig = [
            'attachEndpoint' => route('admin.leads.tags.attach', $lead->id),
            'detachEndpoint' => route('admin.leads.tags.detach', $lead->id),
            'tags' => $lead->tags->map(fn ($tag) => [
                'id' => $tag->id,
                'name' => $tag->name,
                'color' => $tag->color,
            ])->values()->all(),
            'permissions' => [
                'create' => bouncer()->hasPermission('settings.other_settings.tags.create'),
            ],
            'labels' => [
                'settings' => trans('admin::app.leads.view.tags.settings'),
                'placeholder' => trans('admin::app.leads.view.tags.placeholder'),
                'loading' => trans('admin::app.leads.view.tags.loading'),
                'addNew' => trans('admin::app.leads.view.tags.add-new'),
                'noResults' => trans('admin::app.leads.view.tags.no-results'),
                'attached' => trans('admin::app.leads.view.tags.attached'),
                'detach' => trans('admin::app.leads.view.tags.detach'),
                'detached' => trans('admin::app.leads.view.tags.detached'),
                'empty' => trans('admin::app.leads.view.tags.empty'),
            ],
            'routes' => [
                'search' => route('admin.settings.tags.search'),
                'store' => route('admin.settings.tags.store'),
            ],
        ];
    @endphp

    <div class="t-record-show" data-testid="record-show">
        {!! view_render_event('admin.leads.view.left.before', ['lead' => $lead]) !!}

        <aside class="t-record-show__side" data-testid="record-show.side">
            <section class="t-record-panel t-record-show__head">
                <div class="t-record-show__breadcrumbs">
                    <x-admin::breadcrumbs
                        name="leads.view"
                        :entity="$lead"
                    />
                </div>

                <div class="t-record-person__tags">
                    @if ($days > 0)
                        <span class="t-tag-chip t-tag-chip--rotten">
                            <span class="icon-rotten" aria-hidden="true"></span>
                            {{ trans('admin::app.leads.view.rotten-days', ['days' => $days]) }}
                        </span>
                    @endif

                    {!! view_render_event('admin.leads.view.tags.before', ['lead' => $lead]) !!}

                    <x-sijilna-ui::island name="record-tags" :config="$tagsConfig" />

                    {!! view_render_event('admin.leads.view.tags.after', ['lead' => $lead]) !!}
                </div>

                {!! view_render_event('admin.leads.view.title.before', ['lead' => $lead]) !!}

                <h1 class="t-record-show__title" data-testid="record-show.title">{{ $lead->title }}</h1>

                {!! view_render_event('admin.leads.view.title.after', ['lead' => $lead]) !!}

                <div class="t-record-show__actions">
                    {!! view_render_event('admin.leads.view.actions.before', ['lead' => $lead]) !!}

                    @if (bouncer()->hasPermission('mail.compose'))
                        <x-admin::activities.actions.mail
                            :entity="$lead"
                            :emails="collect($lead->person?->emails ?? [])->pluck('value')->filter()->values()->toArray()"
                            entity-control-name="lead_id"
                        />
                    @endif

                    @if (bouncer()->hasPermission('activities.create'))
                        <x-admin::activities.actions.file
                            :entity="$lead"
                            entity-control-name="lead_id"
                        />

                        <x-admin::activities.actions.note
                            :entity="$lead"
                            entity-control-name="lead_id"
                        />

                        <x-admin::activities.actions.activity
                            :entity="$lead"
                            entity-control-name="lead_id"
                        />
                    @endif

                    {!! view_render_event('admin.leads.view.actions.after', ['lead' => $lead]) !!}
                </div>
            </section>

            @include ('admin::leads.view.attributes')

            @include ('admin::leads.view.person')
        </aside>

        {!! view_render_event('admin.leads.view.left.after', ['lead' => $lead]) !!}

        {!! view_render_event('admin.leads.view.right.before', ['lead' => $lead]) !!}

        <main class="t-record-show__main" data-testid="record-show.main">
            @include ('admin::leads.view.stages')

            {!! view_render_event('admin.leads.view.activities.before', ['lead' => $lead]) !!}

            <x-admin::activities
                :endpoint="route('admin.leads.activities.index', $lead->id)"
                :email-detach-endpoint="route('admin.leads.emails.detach', $lead->id)"
                :activeType="request()->query('tab') ?? (request()->query('from') === 'quotes' ? 'quotes' : 'all')"
                :extra-types="[
                    ['name' => 'description', 'label' => trans('admin::app.leads.view.tabs.description')],
                    ['name' => 'products', 'label' => trans('admin::app.leads.view.tabs.products')],
                    ['name' => 'quotes', 'label' => trans('admin::app.leads.view.tabs.quotes')],
                ]"
            >
                <x-slot:products>
                    @include ('admin::leads.view.products')
                </x-slot>

                <x-slot:quotes>
                    @include ('admin::leads.view.quotes')
                </x-slot>

                <x-slot:description>
                    <div class="t-record-description">
                        {{ $lead->description }}
                    </div>
                </x-slot>
            </x-admin::activities>

            {!! view_render_event('admin.leads.view.activities.after', ['lead' => $lead]) !!}
        </main>

        {!! view_render_event('admin.leads.view.right.after', ['lead' => $lead]) !!}
    </div>
</x-admin::layouts>
