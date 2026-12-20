<x-admin::layouts>
    <x-slot:title>
        @lang('admin::app.settings.pipelines.index.title')
    </x-slot>

    <div class="t-settings-page">
        {!! view_render_event('admin.settings.pipelines.index.before') !!}
        <x-admin::breadcrumbs name="settings.pipelines" />
        {!! view_render_event('admin.settings.pipelines.index.after') !!}

        <header class="t-page-header">
            <div class="t-page-header__copy">
                <h1 class="t-page-header__title">
                    @lang('admin::app.settings.pipelines.index.title')
                </h1>
            </div>

            <div class="t-page-header__actions">
                {!! view_render_event('admin.settings.pipelines.index.before') !!}

                    @if (bouncer()->hasPermission('settings.lead.pipelines.create'))
                    <a href="{{ route('admin.settings.pipelines.create') }}" class="t-btn t-btn--primary">
                        @lang('admin::app.settings.pipelines.index.create-btn')
                    </a>
                    @endif

                {!! view_render_event('admin.settings.pipelines.index.after') !!}
            </div>
        </header>
        {!! view_render_event('admin.settings.pipelines.index.datagrid.before') !!}

        <x-admin::datagrid :src="route('admin.settings.pipelines.index')">
            <x-admin::shimmer.datagrid />
        </x-admin::datagrid>
        {!! view_render_event('admin.settings.pipelines.index.datagrid.after') !!}
    </div>
</x-admin::layouts>
