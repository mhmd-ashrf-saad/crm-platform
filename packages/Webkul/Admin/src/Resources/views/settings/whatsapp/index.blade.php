<x-admin::layouts>
    <x-slot:title>
        @lang('admin::app.settings.whatsapp.index.title')
    </x-slot>

    <div class="t-settings-page">
        <header class="t-page-header">
            <div class="t-page-header__copy">
                <h1 class="t-page-header__title">@lang('admin::app.settings.whatsapp.index.title')</h1>
            </div>
        </header>

        <section class="t-section">
            <header class="t-section__header">
                <div class="t-section__copy">
                    <p class="t-section__description">@lang('admin::app.settings.whatsapp.index.info')</p>
                </div>
            </header>

            <div class="t-settings-grid">
                <article class="t-integration-card">
                    <div class="t-integration-card__main">
                        <div class="t-integration-card__copy">
                            <header class="t-integration-card__header">
                                <h3 class="t-integration-card__name">@lang('admin::app.settings.whatsapp.index.inbound')</h3>
                            </header>
                            <p class="t-integration-card__description">
                                @if ($inboundConfigured)
                                    @lang('admin::app.settings.whatsapp.index.inbound-ready')
                                @else
                                    @lang('admin::app.settings.whatsapp.index.inbound-not-ready')
                                @endif
                            </p>
                        </div>
                    </div>
                </article>

                <article class="t-integration-card">
                    <div class="t-integration-card__main">
                        <div class="t-integration-card__copy">
                            <header class="t-integration-card__header">
                                <h3 class="t-integration-card__name">@lang('admin::app.settings.whatsapp.index.outbound')</h3>
                            </header>
                            <p class="t-integration-card__description">
                                @if ($outboundConfigured)
                                    @lang('admin::app.settings.whatsapp.index.outbound-ready')
                                @else
                                    @lang('admin::app.settings.whatsapp.index.outbound-not-ready')
                                @endif
                            </p>
                        </div>
                    </div>
                </article>
            </div>

            <div class="t-data-table-wrap">
                <table class="t-data-table">
                    <tbody>
                        @foreach ($status as $keyName => $configured)
                            <tr>
                                <td dir="ltr">{{ $keyName }}</td>
                                <td>
                                    @if ($configured)
                                        @lang('admin::app.settings.whatsapp.index.configured')
                                    @else
                                        @lang('admin::app.settings.whatsapp.index.not-configured')
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-admin::layouts>