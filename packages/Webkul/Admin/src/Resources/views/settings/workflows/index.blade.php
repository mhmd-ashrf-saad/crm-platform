<x-admin::layouts>
    <x-slot:title>
        @lang('admin::app.settings.workflows.index.title')
    </x-slot>

    <div class="t-settings-page">
        {!! view_render_event('admin.settings.workflows.index.before') !!}
        <x-admin::breadcrumbs name="settings.workflows" />
        {!! view_render_event('admin.settings.workflows.index.after') !!}

        <header class="t-page-header">
            <div class="t-page-header__copy">
                <h1 class="t-page-header__title">
                    @lang('admin::app.settings.workflows.index.title')
                </h1>
            </div>

            <div class="t-page-header__actions">
                {!! view_render_event('admin.settings.workflows.index.before') !!}

                    @if (bouncer()->hasPermission('settings.automation.workflows.create'))
                    <a href="{{ route('admin.settings.workflows.create') }}" class="t-btn t-btn--primary">
                        @lang('admin::app.settings.workflows.index.create-btn')
                    </a>
                    @endif

                {!! view_render_event('admin.settings.workflows.index.after') !!}
            </div>
        </header>
        {!! view_render_event('admin.settings.workflows.index.datagrid.before') !!}

        <x-admin::datagrid :src="route('admin.settings.workflows.index')">
            <x-admin::shimmer.datagrid />
        </x-admin::datagrid>
        {!! view_render_event('admin.settings.workflows.index.datagrid.after') !!}
    </div>
</x-admin::layouts>
