<x-admin::layouts>
    <x-slot:title>
        @lang('admin::app.settings.warehouses.edit.title')
    </x-slot>

    {!! view_render_event('admin.settings.warehouses.edit.form.before', ['warehouse' => $warehouse]) !!}

    <div class="t-settings-page">
        <x-admin::form
            method="PUT"
            :action="route('admin.settings.warehouses.update', $warehouse->id)"
        >
            {!! view_render_event('admin.settings.warehouses.edit.breadcrumbs.before') !!}
            <x-admin::breadcrumbs name="settings.warehouses.edit" :entity="$warehouse" />
            {!! view_render_event('admin.settings.warehouses.edit.breadcrumbs.after') !!}

            <div class="t-save-bar">
                <div class="t-save-bar__leading">
                    <h1 class="t-page-header__title">@lang('admin::app.settings.warehouses.edit.title')</h1>
                </div>

                <div class="t-save-bar__actions">
                    {!! view_render_event('admin.settings.warehouse.edit.save_button.after') !!}

                    @if (bouncer()->hasPermission('settings.inventory.warehouse.edit'))
                        <button type="submit" class="t-btn t-btn--primary">
                            @lang('admin::app.settings.warehouses.edit.save-btn')
                        </button>
                    @endif

                    {!! view_render_event('admin.settings.warehouse.edit.save_button.before') !!}
                </div>
            </div>

            <div class="t-settings-columns" style="margin-block-start: var(--t-spacing-4)">
                <div class="t-settings-columns__main">
                    <section class="t-section">
                        <header class="t-section__header">
                            <div class="t-section__copy">
                                <h2 class="t-section__title">@lang('admin::app.settings.warehouses.edit.contact-info')</h2>
                            </div>
                        </header>

                        {!! view_render_event('admin.settings.warehouses.edit.left.form_controls.before', ['warehouse' => $warehouse]) !!}

                        <x-admin::attributes
                            :custom-attributes="app('Webkul\Attribute\Repositories\AttributeRepository')->findWhere([
                                ['code', 'NOTIN', ['name', 'description']],
                                'entity_type' => 'warehouses',
                            ])->sortBy('sort_order')"
                            :custom-validations="[
                                'contact_address' => ['max:100'],
                                'postcode' => ['postcode'],
                            ]"
                            :entity="$warehouse"
                        />

                        {!! view_render_event('admin.settings.warehouses.edit.left.form_controls.after', ['warehouse' => $warehouse]) !!}
                    </section>
                </div>

                <aside class="t-settings-columns__aside">
                    <section class="t-section">
                        <header class="t-section__header">
                            <div class="t-section__copy">
                                <h2 class="t-section__title">@lang('admin::app.settings.roles.create.general')</h2>
                            </div>
                        </header>

                        {!! view_render_event('admin.settings.warehouses.edit.right.form_controls.before', ['warehouse' => $warehouse]) !!}

                        <x-admin::attributes
                            :custom-attributes="app('Webkul\Attribute\Repositories\AttributeRepository')->findWhere([
                                ['code', 'IN', ['name', 'description']],
                                'entity_type' => 'warehouses',
                            ])->sortBy('sort_order')"
                            :entity="$warehouse"
                        />

                        {!! view_render_event('admin.settings.warehouses.edit.right.form_controls.after', ['warehouse' => $warehouse]) !!}
                    </section>
                </aside>
            </div>
        </x-admin::form>
    </div>

    {!! view_render_event('admin.settings.warehouses.edit.form.after', ['warehouse' => $warehouse]) !!}
</x-admin::layouts>
