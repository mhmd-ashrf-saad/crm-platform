<x-admin::layouts>
    <x-slot:title>
        @lang('admin::app.contacts.persons.view.title', ['name' => strip_tags($person->name)])
    </x-slot>

    @php
        $tagsConfig = [
            'attachEndpoint' => route('admin.contacts.persons.tags.attach', $person->id),
            'detachEndpoint' => route('admin.contacts.persons.tags.detach', $person->id),
            'tags' => $person->tags->map(fn ($tag) => [
                'id' => $tag->id,
                'name' => $tag->name,
                'color' => $tag->color,
            ])->values()->all(),
            'permissions' => [
                'create' => bouncer()->hasPermission('settings.other_settings.tags.create'),
            ],
            'labels' => [
                'settings' => trans('admin::app.contacts.persons.view.tags.settings'),
                'placeholder' => trans('admin::app.contacts.persons.view.tags.placeholder'),
                'loading' => trans('admin::app.contacts.persons.view.tags.loading'),
                'addNew' => trans('admin::app.contacts.persons.view.tags.add-new'),
                'noResults' => trans('admin::app.contacts.persons.view.tags.no-results'),
                'attached' => trans('admin::app.contacts.persons.view.tags.attached'),
                'detach' => trans('admin::app.contacts.persons.view.tags.detach'),
                'detached' => trans('admin::app.contacts.persons.view.tags.detached'),
                'empty' => trans('admin::app.contacts.persons.view.tags.empty'),
            ],
            'routes' => [
                'search' => route('admin.settings.tags.search'),
                'store' => route('admin.settings.tags.store'),
            ],
        ];
    @endphp

    <div class="t-record-show">
        <!-- Left Panel -->
        {!! view_render_event('admin.contact.persons.view.left.before', ['person' => $person]) !!}

        <aside class="t-record-show__side">
            <section class="t-record-panel t-record-show__head">
                <div class="t-record-show__breadcrumbs">
                    <x-admin::breadcrumbs
                        name="contacts.persons.view"
                        :entity="$person"
                    />
                </div>

                {!! view_render_event('admin.contact.persons.view.tags.before', ['person' => $person]) !!}

                <!-- Tags -->
                <div class="t-record-person__tags">
                    <x-sijilna-ui::island name="record-tags" :config="$tagsConfig" />
                </div>

                {!! view_render_event('admin.contact.persons.view.tags.after', ['person' => $person]) !!}

                {!! view_render_event('admin.contact.persons.view.title.before', ['person' => $person]) !!}

                <!-- Title -->
                <h1 class="t-record-show__title">{{ $person->name }}</h1>

                @if ($person->job_title)
                    <p class="t-record-person__meta">{{ $person->job_title }}</p>
                @endif

                {!! view_render_event('admin.contact.persons.view.title.after', ['person' => $person]) !!}

                <!-- Activity Actions -->
                <div class="t-record-show__actions">
                    {!! view_render_event('admin.contact.persons.view.actions.before', ['person' => $person]) !!}

                    <!-- Mail Activity Action -->
                    <x-admin::activities.actions.mail
                        :entity="$person"
                        entity-control-name="person_id"
                    />

                    <!-- File Activity Action -->
                    <x-admin::activities.actions.file
                        :entity="$person"
                        entity-control-name="person_id"
                    />

                    <!-- Note Activity Action -->
                    <x-admin::activities.actions.note
                        :entity="$person"
                        entity-control-name="person_id"
                    />

                    <!-- Activity Action -->
                    <x-admin::activities.actions.activity
                        :entity="$person"
                        entity-control-name="person_id"
                    />

                    {!! view_render_event('admin.contact.persons.view.actions.after', ['person' => $person]) !!}
                </div>
            </section>

            <!-- Person Attributes -->
            @include ('admin::contacts.persons.view.attributes')

            <!-- Contact Organization -->
            @include ('admin::contacts.persons.view.organization')
        </aside>

        {!! view_render_event('admin.contact.persons.view.left.after', ['person' => $person]) !!}

        <!-- Right Panel -->
        <main class="t-record-show__main">
            {!! view_render_event('admin.contact.persons.view.right.before', ['person' => $person]) !!}

            <!-- Activities Timeline -->
            <x-admin::activities :endpoint="route('admin.contacts.persons.activities.index', $person->id)" />

            {!! view_render_event('admin.contact.persons.view.right.after', ['person' => $person]) !!}
        </main>
    </div>
</x-admin::layouts>
