<x-admin::layouts>
    <x-slot:title>
        @lang('admin::app.settings.attributes.index.title')
    </x-slot>

    <div class="t-settings-page">
        {!! view_render_event('admin.settings.attributes.index.before') !!}
        <x-admin::breadcrumbs name="settings.attributes" />
        {!! view_render_event('admin.settings.attributes.index.after') !!}

        <header class="t-page-header">
            <div class="t-page-header__copy">
                <h1 class="t-page-header__title">
                    @lang('admin::app.settings.attributes.index.title')
                </h1>
            </div>

            <div class="t-page-header__actions">
                {!! view_render_event('admin.settings.attributes.index.before') !!}

                    @if (bouncer()->hasPermission('settings.automation.attributes.create'))
                    <a href="{{ route('admin.settings.attributes.create') }}" class="t-btn t-btn--primary">
                        @lang('admin::app.settings.attributes.index.create-btn')
                    </a>
                    @endif

                {!! view_render_event('admin.settings.attributes.index.after') !!}
            </div>
        </header>
        {!! view_render_event('admin.settings.attributes.index.datagrid.before') !!}

        <x-admin::datagrid :src="route('admin.settings.attributes.index')">
            <x-admin::shimmer.datagrid />
        </x-admin::datagrid>
        {!! view_render_event('admin.settings.attributes.index.datagrid.after') !!}
    </div>
</x-admin::layouts>
