<x-admin::layouts>
    <x-slot:title>
        {{ menu()->getLabel('products', 'admin::app.products.index.title') }}
    </x-slot>

    <div class="t-settings-page">
        <x-admin::breadcrumbs name="products" />

        <header class="t-page-header">
            <div class="t-page-header__copy">
                <h1 class="t-page-header__title">
                    {{ menu()->getLabel('products', 'admin::app.products.index.title') }}
                </h1>
            </div>

            <div class="t-page-header__actions">
                {!! view_render_event('admin.products.index.create_button.before') !!}

                @if (bouncer()->hasPermission('products.create'))
                    <a href="{{ route('admin.products.create') }}" class="t-btn t-btn--primary">
                        @lang('admin::app.products.index.create-btn')
                    </a>
                @endif

                {!! view_render_event('admin.products.index.create_button.after') !!}
            </div>
        </header>

        {!! view_render_event('admin.products.index.datagrid.before') !!}

        <x-admin::datagrid :src="route('admin.products.index')">
            <x-admin::shimmer.datagrid />
        </x-admin::datagrid>

        {!! view_render_event('admin.products.index.datagrid.after') !!}
    </div>
</x-admin::layouts>
