<x-admin::layouts>
    <x-slot:title>
        @lang('admin::app.products.edit.title')
    </x-slot>

    {!! view_render_event('admin.products.edit.form.before') !!}

    <div class="t-settings-page">
        <x-admin::form
            :action="route('admin.products.update', $product->id)"
            encType="multipart/form-data"
            method="PUT"
        >
            <x-admin::breadcrumbs name="products.edit" :entity="$product" />

            <div class="t-save-bar">
                <div class="t-save-bar__leading">
                    <h1 class="t-page-header__title">@lang('admin::app.products.edit.title')</h1>
                </div>

                <div class="t-save-bar__actions">
                    {!! view_render_event('admin.products.edit.create_button.before', ['product' => $product]) !!}

                    <button type="submit" class="t-btn t-btn--primary">
                        @lang('admin::app.products.create.save-btn')
                    </button>

                    {!! view_render_event('admin.products.edit.create_button.after', ['product' => $product]) !!}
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

                        {!! view_render_event('admin.products.edit.attributes.before', ['product' => $product]) !!}

                        <x-admin::attributes
                            :custom-attributes="app('Webkul\Attribute\Repositories\AttributeRepository')->findWhere([
                                'entity_type' => 'products',
                                ['code', 'NOTIN', ['price', 'quantity']],
                            ])"
                            :entity="$product"
                        />

                        {!! view_render_event('admin.products.edit.attributes.after', ['product' => $product]) !!}
                    </section>
                </div>

                <aside class="t-settings-columns__aside">
                    {!! view_render_event('admin.products.edit.accordion.before', ['product' => $product]) !!}

                    <section class="t-section">
                        {!! view_render_event('admin.products.edit.accordion.header.before', ['product' => $product]) !!}

                        <header class="t-section__header">
                            <div class="t-section__copy">
                                <h2 class="t-section__title">@lang('admin::app.products.create.price')</h2>
                            </div>
                        </header>

                        {!! view_render_event('admin.products.edit.accordion.header.after', ['product' => $product]) !!}

                        {!! view_render_event('admin.products.edit.accordion.content.attributes.before', ['product' => $product]) !!}

                        <x-admin::attributes
                            :custom-attributes="app('Webkul\Attribute\Repositories\AttributeRepository')->findWhere([
                                'entity_type' => 'products',
                                ['code', 'IN', ['price', 'quantity']],
                            ])"
                            :entity="$product"
                        />

                        {!! view_render_event('admin.products.edit.accordion.content.attributes.after', ['product' => $product]) !!}
                    </section>

                    {!! view_render_event('admin.products.edit.accordion.after', ['product' => $product]) !!}
                </aside>
            </div>
        </x-admin::form>
    </div>

    {!! view_render_event('admin.products.edit.form.after') !!}
</x-admin::layouts>
