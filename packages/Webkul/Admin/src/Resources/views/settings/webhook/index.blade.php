<x-admin::layouts>
    <x-slot:title>
        @lang('admin::app.settings.webhooks.index.title')
    </x-slot>

    <div class="t-settings-page">
        {!! view_render_event('admin.settings.webhooks.breadcrumbs.datagrid.before') !!}
        <x-admin::breadcrumbs name="settings.webhooks" />
        {!! view_render_event('admin.settings.webhooks.breadcrumbs.datagrid.after') !!}

        <header class="t-page-header">
            <div class="t-page-header__copy">
                <h1 class="t-page-header__title">
                    @lang('admin::app.settings.webhooks.index.title')
                </h1>
            </div>

            <div class="t-page-header__actions">
                {!! view_render_event('admin.settings.webhooks.create_button.datagrid.before') !!}

                    <a href="{{ route('admin.settings.webhooks.create') }}" class="t-btn t-btn--primary">
                        @lang('admin::app.settings.webhooks.index.create-btn')
                    </a>

                {!! view_render_event('admin.settings.webhooks.create_button.datagrid.after') !!}
            </div>
        </header>
        {!! view_render_event('admin.settings.webhooks.index.datagrid.before') !!}

        <x-admin::datagrid :src="route('admin.settings.webhooks.index')">
            <x-admin::shimmer.datagrid />
        </x-admin::datagrid>
        {!! view_render_event('admin.settings.webhooks.index.datagrid.after') !!}
    </div>
</x-admin::layouts>
