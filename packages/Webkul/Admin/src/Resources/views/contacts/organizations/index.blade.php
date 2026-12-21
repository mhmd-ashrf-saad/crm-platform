<x-admin::layouts>
    <!-- Page Title -->
    <x-slot:title>
        {{ menu()->getLabel('contacts.organizations', 'admin::app.contacts.organizations.index.title') }}
    </x-slot>

    <div class="t-settings-page">
        {!! view_render_event('admin.organizations.index.breadcrumbs.before') !!}

        <header class="t-page-header">
            <div class="t-page-header__copy">
                <!-- Breadcrumbs -->
                <x-admin::breadcrumbs name="contacts.organizations" />

                <h1 class="t-page-header__title">
                    {{ menu()->getLabel('contacts.organizations', 'admin::app.contacts.organizations.index.title') }}
                </h1>
            </div>

            <div class="t-page-header__actions">
                {!! view_render_event('admin.organizations.index.create_button.before') !!}

                @if (bouncer()->hasPermission('contacts.organizations.create'))
                    <a
                        href="{{ route('admin.contacts.organizations.create') }}"
                        class="t-btn t-btn--primary"
                    >
                        @lang('admin::app.contacts.organizations.index.create-btn')
                    </a>
                @endif

                {!! view_render_event('admin.organizations.index.create_button.after') !!}
            </div>
        </header>

        {!! view_render_event('admin.organizations.index.breadcrumbs.before') !!}

        {!! view_render_event('admin.organizations.datagrid.index.before') !!}

        <x-admin::datagrid :src="route('admin.contacts.organizations.index')">
            <!-- DataGrid Shimmer -->
            <x-admin::shimmer.datagrid />
        </x-admin::datagrid>

        {!! view_render_event('admin.organizations.datagrid.index.after') !!}
    </div>
</x-admin::layouts>
