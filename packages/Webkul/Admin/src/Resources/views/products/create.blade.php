<x-admin::layouts>
    <x-slot:title>
        @lang('admin::app.products.create.title')
    </x-slot>

    {!! view_render_event('admin.products.create.form.before') !!}

    <div class="t-settings-page">
        <x-admin::form
            :action="route('admin.products.store')"
            method="POST"
        >
            <x-admin::breadcrumbs name="products.create" />

            <div class="t-save-bar">
                <div class="t-save-bar__leading">
                    <h1 class="t-page-header__title">@lang('admin::app.products.create.title')</h1>
                </div>

                <div class="t-save-bar__actions">
                    {!! view_render_event('admin.products.create.breadcrumbs.before') !!}
                    {!! view_render_event('admin.products.create.breadcrumbs.after') !!}

                    <a href="{{ route('admin.products.index') }}" class="t-btn t-btn--tertiary">
                        @lang('admin::app.configuration.index.back')
                    </a>

                    {!! view_render_event('admin.products.create.save_button.before') !!}

                    @if (bouncer()->hasPermission('settings.user.groups.create'))
                        <button type="submit" class="t-btn t-btn--primary">
                            @lang('admin::app.products.create.save-btn')
                        </button>
                    @endif

                    {!! view_render_event('admin.products.create.save_button.after') !!}
                </div>
            </div>

            <div class="t-settings-columns" style="margin-block-start: var(--t-spacing-4)">
                <div class="t-settings-columns__main">
                    <section class="t-section">
                        <header class="t-section__header">
                            <div class="t-section__copy">
                                <h2 class="t-section__title">@lang('admin::app.products.create.general')</h2>
                            </div>
                        </header>

                        {!! view_render_event('admin.products.create.attributes.before') !!}

                        <x-admin::attributes
                            :custom-attributes="app('Webkul\Attribute\Repositories\AttributeRepository')->findWhere([
                                'entity_type' => 'products',
                                ['code', 'NOTIN', ['price', 'quantity']],
                            ])"
                        />

                        {!! view_render_event('admin.products.create.attributes.after') !!}
                    </section>
                </div>

                <aside class="t-settings-columns__aside">
                    {!! view_render_event('admin.products.create.accordion.before') !!}

                    <section class="t-section">
                        {!! view_render_event('admin.products.create.accordion.header.before') !!}

                        <header class="t-section__header">
                            <div class="t-section__copy">
                                <h2 class="t-section__title">@lang('admin::app.products.create.price')</h2>
                            </div>
                        </header>

                        {!! view_render_event('admin.products.create.accordion.header.after') !!}

                        {!! view_render_event('admin.products.create.accordion.content.attributes.before') !!}

                        <x-admin::attributes
                            :custom-attributes="app('Webkul\Attribute\Repositories\AttributeRepository')->findWhere([
                                'entity_type' => 'products',
                                ['code', 'IN', ['price', 'quantity']],
                            ])"
                        />

                        {!! view_render_event('admin.products.create.accordion.content.attributes.after') !!}
                    </section>

                    {!! view_render_event('admin.products.create.accordion.before') !!}
                </aside>
            </div>
        </x-admin::form>
    </div>

    {!! view_render_event('admin.products.create.form.after') !!}
</x-admin::layouts>
