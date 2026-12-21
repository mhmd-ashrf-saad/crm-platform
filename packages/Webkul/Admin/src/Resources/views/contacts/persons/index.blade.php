<x-admin::layouts>
    <x-slot:title>
        {{ menu()->getLabel('contacts.persons', 'admin::app.contacts.persons.index.title') }}
    </x-slot>

    <div class="t-settings-page">
        <header class="t-page-header">
            <div class="t-page-header__copy">
                <x-admin::breadcrumbs name="contacts.persons" />

                <h1 class="t-page-header__title">
                    {{ menu()->getLabel('contacts.persons', 'admin::app.contacts.persons.index.title') }}
                </h1>
            </div>

            <div class="t-page-header__actions">
                <!-- Export Modal -->
                <x-admin::datagrid.export
                    :src="route('admin.contacts.persons.index')"
                    permission="contacts.persons.export"
                    :google-contacts-src="bouncer()->hasPermission('contacts.persons.export_google') ? route('admin.contacts.persons.google_export.store') : null"
                />

                {!! view_render_event('admin.persons.index.create_button.before') !!}

                @if (bouncer()->hasPermission('contacts.persons.create'))
                    <a
                        href="{{ route('admin.contacts.persons.create') }}"
                        class="t-btn t-btn--primary"
                    >
                        @lang('admin::app.contacts.persons.index.create-btn')
                    </a>
                @endif

                {!! view_render_event('admin.persons.index.create_button.after') !!}
            </div>
        </header>

        {!! view_render_event('admin.persons.index.datagrid.before') !!}

        <x-admin::datagrid
            :src="route('admin.contacts.persons.index')"
            :default-columns="['person_name', 'emails', 'contact_numbers', 'organization']"
        >
            <!-- Datagrid shimmer -->
            <x-admin::shimmer.datagrid />
        </x-admin::datagrid>

        {!! view_render_event('admin.persons.index.datagrid.after') !!}
    </div>
</x-admin::layouts>
