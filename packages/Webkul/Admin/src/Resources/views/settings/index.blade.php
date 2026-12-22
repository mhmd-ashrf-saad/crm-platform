<x-admin::layouts>
    <x-slot:title>
        @lang('admin::app.settings.title')
    </x-slot>

    @php
        $settingsIconMap = [
            'icon-settings-group' => 'settings',
            'icon-role' => 'settings',
            'icon-user' => 'user',
            'icon-settings-pipeline' => 'filter',
            'icon-settings-sources' => 'leads',
            'icon-settings-type' => 'columns',
            'icon-settings-warehouse' => 'product',
            'icon-attribute' => 'columns',
            'icon-settings-mail' => 'mail',
            'icon-calendar' => 'activity',
            'icon-note' => 'quote',
            'icon-settings-webhooks' => 'external',
            'icon-settings-flow' => 'activity',
            'icon-download' => 'export',
            'icon-settings-tag' => 'info',
            'icon-settings' => 'settings',
        ];
    @endphp

    <div class="t-settings-page">
        <x-admin::breadcrumbs name="settings" />

        <header class="t-page-header">
            <div class="t-page-header__copy">
                <h1 class="t-page-header__title">@lang('admin::app.settings.title')</h1>
            </div>
        </header>

        @foreach (menu()->getAdminMenuByKey('settings')->getChildren() as $setting)
            <section class="t-settings-group">
                <h2 class="t-settings-group-title">{{ $setting->getName() }}</h2>

                @if ($setting->getInfo())
                    <p class="t-settings-group-description">{{ $setting->getInfo() }}</p>
                @endif

                <div class="t-settings-grid">
                    @foreach ($setting->getChildren() as $key => $child)
                        <a class="t-settings-card-link" href="{{ $child->getUrl() }}" data-testid="settings.card">
                            <span class="t-settings-card-link__icon" aria-hidden="true">
                                <x-sijilna-ui::icon :name="$settingsIconMap[$child->getIcon()] ?? 'settings'" :size="20" />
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
    </div>
</x-admin::layouts>
