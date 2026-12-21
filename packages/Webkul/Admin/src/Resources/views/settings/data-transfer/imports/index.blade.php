<x-admin::layouts>
    <x-slot:title>
        @lang('admin::app.settings.data-transfer.imports.index.title')
    </x-slot>

    <div class="t-settings-page">
        {!! view_render_event('admin.settings.data_transfers.index.before') !!}
        <x-admin::breadcrumbs name="settings.data_transfers" />
        {!! view_render_event('admin.settings.data_transfers.index.after') !!}

        <header class="t-page-header">
            <div class="t-page-header__copy">
                <h1 class="t-page-header__title">
                    @lang('admin::app.settings.data-transfer.imports.index.title')
                </h1>
            </div>

            <div class="t-page-header__actions">
                {!! view_render_event('admin.settings.data_transfers.index.before') !!}

                    @if (bouncer()->hasPermission('settings.automation.data_transfer.imports.create'))
                    <a href="{{ route('admin.settings.data_transfer.imports.create') }}" class="t-btn t-btn--primary">
                        @lang('admin::app.settings.data-transfer.imports.index.button-title')
                    </a>
                    @endif

                {!! view_render_event('admin.settings.data_transfers.index.after') !!}
            </div>
        </header>
        {!! view_render_event('admin.settings.data_transfers.index.datagrid.before') !!}

        <x-admin::datagrid :src="route('admin.settings.data_transfer.imports.index')">
            <x-admin::shimmer.datagrid />
        </x-admin::datagrid>
        {!! view_render_event('admin.settings.data_transfers.index.datagrid.after') !!}
    </div>
</x-admin::layouts>
