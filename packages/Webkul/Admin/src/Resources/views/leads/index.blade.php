<x-admin::layouts>
    <x-slot:title>
        {{ menu()->getLabel('leads', 'admin::app.leads.index.title') }}
    </x-slot>

    {!! view_render_event('admin.leads.index.header.before') !!}

    <header class="t-page-header t-leads-header" data-testid="page-header">
        {!! view_render_event('admin.leads.index.header.left.before') !!}

        <div class="t-page-header__copy">
            <x-admin::breadcrumbs name="leads" />

            <h1 class="t-page-header__title">
                {{ menu()->getLabel('leads', 'admin::app.leads.index.title') }}
            </h1>
        </div>

        {!! view_render_event('admin.leads.index.header.left.after') !!}

        {!! view_render_event('admin.leads.index.header.right.before') !!}

        <div class="t-page-header__actions">
            @if(core()->getConfigData('general.magic_ai.doc_generation.enabled'))
                @include('admin::leads.index.upload')
            @endif

            @if ((request()->view_type ?? "kanban") == "table")
                <x-admin::datagrid.export
                    :src="route('admin.leads.index')"
                    permission="leads.export"
                />
            @endif

            @if (bouncer()->hasPermission('leads.create'))
                <a
                    href="{{ route('admin.leads.create', request()->query()) }}"
                    class="t-btn t-btn--primary"
                >
                    @lang('admin::app.leads.index.create-btn')
                </a>
            @endif
        </div>

        {!! view_render_event('admin.leads.index.header.right.after') !!}
    </header>

    {!! view_render_event('admin.leads.index.header.after') !!}

    {!! view_render_event('admin.leads.index.content.before') !!}

    <div class="[&>*>*>*.toolbarRight]:max-lg:w-full [&>*>*>*.toolbarRight]:max-lg:justify-between [&>*>*>*.toolbarRight]:max-md:gap-y-2 [&>*>*>*.toolbarRight]:max-md:flex-wrap mt-3.5 [&>*>*:nth-child(1)]:max-lg:!flex-wrap">
        @if ((request()->view_type ?? "kanban") == "table")
            @include('admin::leads.index.table')
        @else
            @include('admin::leads.index.kanban')
        @endif
    </div>

    {!! view_render_event('admin.leads.index.content.after') !!}
</x-admin::layouts>
