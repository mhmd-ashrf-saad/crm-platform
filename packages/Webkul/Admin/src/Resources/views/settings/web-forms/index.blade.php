<x-admin::layouts>
    <x-slot:title>
        @lang('admin::app.settings.webforms.index.title')
    </x-slot>

    <div class="t-settings-page">
        <x-admin::breadcrumbs name="settings.web_forms" />

        <header class="t-page-header">
            <div class="t-page-header__copy">
                <h1 class="t-page-header__title">@lang('admin::app.settings.webforms.index.title')</h1>
            </div>

            <div class="t-page-header__actions">
                {!! view_render_event('admin.settings.web_forms.index.create_button.before') !!}

                @if (bouncer()->hasPermission('admin.settings.web_forms.create'))
                    <a href="{{ route('admin.settings.web_forms.create') }}" class="t-btn t-btn--primary">
                        @lang('admin::app.settings.webforms.index.create-btn')
                    </a>
                @endif

                {!! view_render_event('admin.settings.web_forms.index.create_button.after') !!}
            </div>
        </header>

        {!! view_render_event('admin.settings.web_forms.index.datagrid.before') !!}

        <x-admin::datagrid :src="route('admin.settings.web_forms.index')">
            <x-admin::shimmer.settings.web-forms />
        </x-admin::datagrid>

        {!! view_render_event('admin.settings.web_forms.index.datagrid.after') !!}
    </div>
</x-admin::layouts>