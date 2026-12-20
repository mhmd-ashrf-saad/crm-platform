<x-admin::layouts>
    <x-slot:title>
        {{ menu()->getLabel('configuration', 'admin::app.configuration.index.title') }}
    </x-slot>

    <div class="t-settings-page">
        <x-admin::breadcrumbs name="configuration" />

        {!! view_render_event('admin.configuration.index.header.before') !!}

        <header class="t-page-header">
            <div class="t-page-header__copy">
                <h1 class="t-page-header__title">
                    {{ menu()->getLabel('configuration', 'admin::app.configuration.index.title') }}
                </h1>
            </div>

            {!! view_render_event('admin.configuration.index.header.configuration_search.before') !!}

            <x-sijilna-ui::island
                name="configuration-search"
                :config="[
                    'src' => route('admin.configuration.search'),
                    'labels' => [
                        'placeholder' => trans('admin::app.configuration.index.search'),
                        'loading' => trans('admin::app.components.datagrid.table.loading'),
                        'noResults' => trans('admin::app.configuration.index.search'),
                    ],
                ]"
            />

            {!! view_render_event('admin.configuration.index.header.configuration_search.after') !!}
        </header>

        {!! view_render_event('admin.configuration.index.header.after') !!}

        {!! view_render_event('admin.configuration.index.content.before') !!}

        @foreach (system_config()->getItems() as $item)
            <section class="t-settings-group">
                <h2 class="t-settings-group-title">{{ $item->getName() }}</h2>

                @if ($item->getInfo())
                    <p class="t-settings-group-description">{{ $item->getInfo() }}</p>
                @endif

                <div class="t-settings-grid">
                    @foreach ($item->getChildren() as $key => $child)
                        <a
                            class="t-settings-card-link"
                            href="{{ route('admin.configuration.index', ($item->getKey() . '/' . $key)) }}"
                        >
                            <span class="t-settings-card-link__icon" aria-hidden="true">
                                <x-sijilna-ui::icon name="settings" :size="20" />
                            </span>

                            <span class="t-settings-card-link__copy">
                                <span class="t-settings-card-link__title">{{ $child->getName() }}</span>
                                <span class="t-settings-card-link__description">{{ $child->getInfo() }}</span>
                            </span>
                        </a>
                    @endforeach
                </div>
            </section>
        @endforeach

        {!! view_render_event('admin.configuration.index.content.after') !!}
    </div>
</x-admin::layouts>
