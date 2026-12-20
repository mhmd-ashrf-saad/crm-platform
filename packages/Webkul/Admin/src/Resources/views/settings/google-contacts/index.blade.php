<x-admin::layouts>
    <x-slot:title>
        @lang('admin::app.settings.google-contacts.index.title')
    </x-slot>

    <div class="t-settings-page">
        <x-admin::breadcrumbs name="settings.google_contacts" />

        <header class="t-page-header">
            <div class="t-page-header__copy">
                <h1 class="t-page-header__title">@lang('admin::app.settings.google-contacts.index.title')</h1>
            </div>
        </header>

        <section class="t-section">
            @if ($account)
                <p class="t-section__description">
                    {{ trans('admin::app.settings.google-contacts.index.connected-info', ['email' => $account->google_email]) }}
                </p>

                <form method="POST" action="{{ route('admin.settings.google_contacts.disconnect') }}">
                    @csrf

                    <button type="submit" class="t-btn t-btn--secondary">
                        @lang('admin::app.settings.google-contacts.index.disconnect-btn')
                    </button>
                </form>
            @else
                <p class="t-section__description">
                    @lang('admin::app.settings.google-contacts.index.not-connected-info')
                </p>

                <div class="t-form-actions" style="justify-content: flex-start">
                    <a href="{{ route('admin.settings.google_contacts.connect') }}" class="t-btn t-btn--primary">
                        @lang('admin::app.settings.google-contacts.index.connect-btn')
                    </a>
                </div>
            @endif
        </section>
    </div>
</x-admin::layouts>