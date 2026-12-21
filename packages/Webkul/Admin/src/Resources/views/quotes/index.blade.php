<x-admin::layouts>
    <x-slot:title>
        {{ menu()->getLabel('quotes', 'admin::app.quotes.index.title') }}
    </x-slot>

    {!! view_render_event('admin.quotes.index.header.before') !!}

    <header class="t-page-header">
        <div class="t-page-header__copy">
            <x-admin::breadcrumbs name="quotes" />

            <h1 class="t-page-header__title">
                {{ menu()->getLabel('quotes', 'admin::app.quotes.index.title') }}
            </h1>
        </div>

        <div class="t-page-header__actions">
            {!! view_render_event('admin.quotes.index.create_button.before') !!}

            @if (bouncer()->hasPermission('quotes.create'))
                <a
                    href="{{ route('admin.quotes.create', request()->query()) }}"
                    class="t-btn t-btn--primary"
                >
                    @lang('admin::app.quotes.index.create-btn')
                </a>
            @endif

            {!! view_render_event('admin.quotes.index.create_button.after') !!}
        </div>
    </header>

    {!! view_render_event('admin.quotes.index.header.after') !!}

    {!! view_render_event('admin.quotes.index.datagrid.before') !!}

    <x-admin::datagrid :src="route('admin.quotes.index')" />

    {!! view_render_event('admin.quotes.index.datagrid.after') !!}
</x-admin::layouts>
