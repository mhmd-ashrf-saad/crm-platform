<x-admin::layouts>
    <x-slot:title>
        @lang('admin::app.settings.roles.index.title')
    </x-slot>

    <div class="t-settings-page">
        {!! view_render_event('admin.settings.roles.index.before') !!}
        <x-admin::breadcrumbs name="settings.roles" />
        {!! view_render_event('admin.settings.roles.index.after') !!}

        <header class="t-page-header">
            <div class="t-page-header__copy">
                <h1 class="t-page-header__title">
                    @lang('admin::app.settings.roles.index.title')
                </h1>
            </div>

            <div class="t-page-header__actions">
                {!! view_render_event('admin.settings.roles.index.before') !!}

                    @if (bouncer()->hasPermission('settings.user.roles.create'))
                    <a href="{{ route('admin.settings.roles.create') }}" class="t-btn t-btn--primary">
                        @lang('admin::app.settings.roles.index.create-btn')
                    </a>
                    @endif

                {!! view_render_event('admin.settings.roles.index.after') !!}
            </div>
        </header>
        <x-admin::datagrid :src="route('admin.settings.roles.index')">
            <x-admin::shimmer.datagrid />
        </x-admin::datagrid>
    </div>
</x-admin::layouts>
