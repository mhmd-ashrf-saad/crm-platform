<x-admin::layouts>
    <x-slot:title>
        @lang('admin::app.settings.warehouses.create.title')
    </x-slot>

    {!! view_render_event('admin.settings.warehouses.create.form.before') !!}

    <div class="t-settings-page">
        <x-admin::form
            :action="route('admin.settings.warehouses.store')"
            method="POST"
        >
            <x-admin::breadcrumbs name="settings.warehouses.create" />

            <div class="t-save-bar">
                <div class="t-save-bar__leading">
                    <h1 class="t-page-header__title">@lang('admin::app.settings.warehouses.create.title')</h1>
                </div>

                <div class="t-save-bar__actions">
                    {!! view_render_event('admin.settings.warehouses.create.breadcrumbs.before') !!}
                    {!! view_render_event('admin.settings.warehouses.create.breadcrumbs.after') !!}

                    {!! view_render_event('admin.settings.warehouses.create.save_button.before') !!}

                    @if (bouncer()->hasPermission('settings.inventory.warehouse.create'))
                        <button type="submit" class="t-btn t-btn--primary">
                            @lang('admin::app.settings.warehouses.create.save-btn')
                        </button>
                    @endif

                    {!! view_render_event('admin.settings.warehouses.create.save_button.after') !!}
                </div>
            </div>

            <div class="t-settings-columns" style="margin-block-start: var(--t-spacing-4)">
                <div class="t-settings-columns__main">
                    <section class="t-section">
                        <header class="t-section__header">
                            <div class="t-section__copy">
                                <h2 class="t-section__title">@lang('admin::app.settings.warehouses.create.contact-info')</h2>
                            </div>
                        </header>

                        {!! view_render_event('admin.settings.warehouses.create.left.form_controls.before') !!}

                        <x-admin::attributes
                            :custom-attributes="app('Webkul\Attribute\Repositories\AttributeRepository')->findWhere([
                                ['code', 'NOTIN', ['name', 'description']],
                                'entity_type' => 'warehouses',
                            ])->sortBy('sort_order')"
                            :custom-validations="[
                                'contact_address' => ['max:100'],
                                'postcode' => ['postcode'],
                            ]"
                        />

                        {!! view_render_event('admin.settings.warehouses.create.left.form_controls.after') !!}
                    </section>
                </div>

                <aside class="t-settings-columns__aside">
                    <section class="t-section">
                        <header class="t-section__header">
                            <div class="t-section__copy">
                                <h2 class="t-section__title">@lang('admin::app.settings.roles.create.general')</h2>
                            </div>
                        </header>

                        {!! view_render_event('admin.settings.warehouses.create.right.form_controls.before') !!}

                        <x-admin::attributes
                            :custom-attributes="app('Webkul\Attribute\Repositories\AttributeRepository')->findWhere([
                                ['code', 'IN', ['name', 'description']],
                                'entity_type' => 'warehouses',
                            ])->sortBy('sort_order')"
                        />

                        {!! view_render_event('admin.settings.warehouses.create.right.form_controls.after') !!}
                    </section>
                </aside>
            </div>
        </x-admin::form>
    </div>

    {!! view_render_event('admin.settings.warehouses.create.form.after') !!}
</x-admin::layouts>
