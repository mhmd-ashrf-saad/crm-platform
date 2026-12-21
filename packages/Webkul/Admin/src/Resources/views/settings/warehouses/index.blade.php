<x-admin::layouts>
    <x-slot:title>
        @lang('admin::app.settings.warehouses.index.title')
    </x-slot>

    <div class="t-settings-page">
        <x-admin::breadcrumbs name="settings.warehouses" />

        <header class="t-page-header">
            <div class="t-page-header__copy">
                <h1 class="t-page-header__title">@lang('admin::app.settings.warehouses.index.title')</h1>
            </div>

            <div class="t-page-header__actions">
                {!! view_render_event('admin.settings.warehouses.index.create_button.before') !!}

                @if (bouncer()->hasPermission('settings.inventory.warehouse.create'))
                    <a href="{{ route('admin.settings.warehouses.create') }}" class="t-btn t-btn--primary">
                        @lang('admin::app.settings.warehouses.index.create-btn')
                    </a>
                @endif

                {!! view_render_event('admin.settings.warehouses.index.create_button.after') !!}
            </div>
        </header>

        {!! view_render_event('admin.settings.warehouses.index.datagrid.before') !!}

        <x-admin::datagrid :src="route('admin.settings.warehouses.index')">
            <x-admin::shimmer.datagrid />
        </x-admin::datagrid>

        {!! view_render_event('admin.settings.warehouses.index.datagrid.after') !!}
    </div>
</x-admin::layouts>
