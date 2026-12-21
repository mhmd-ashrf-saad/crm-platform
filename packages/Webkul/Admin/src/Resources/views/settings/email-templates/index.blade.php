<x-admin::layouts>
    <x-slot:title>
        @lang('admin::app.settings.email-template.index.title')
    </x-slot>

    <div class="t-settings-page">
        {!! view_render_event('admin.settings.email_template.index.before') !!}
        <x-admin::breadcrumbs name="settings.email_templates" />
        {!! view_render_event('admin.settings.email_template.index.after') !!}

        <header class="t-page-header">
            <div class="t-page-header__copy">
                <h1 class="t-page-header__title">
                    @lang('admin::app.settings.email-template.index.title')
                </h1>
            </div>

            <div class="t-page-header__actions">
                {!! view_render_event('admin.settings.email_template.index.before') !!}

                    @if (bouncer()->hasPermission('settings.automation.email_templates.create'))
                    <a href="{{ route('admin.settings.email_templates.create') }}" class="t-btn t-btn--primary">
                        @lang('admin::app.settings.email-template.index.create-btn')
                    </a>
                    @endif

                {!! view_render_event('admin.settings.email_template.index.after') !!}
            </div>
        </header>
        {!! view_render_event('admin.settings.email_template.index.datagrid.before') !!}

        <x-admin::datagrid :src="route('admin.settings.email_templates.index')">
            <x-admin::shimmer.datagrid />
        </x-admin::datagrid>
        {!! view_render_event('admin.settings.email_template.index.datagrid.after') !!}
    </div>
</x-admin::layouts>
