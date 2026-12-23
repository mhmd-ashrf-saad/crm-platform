<x-admin::layouts>
    <x-slot:title>
        @lang('admin::app.settings.api_tokens.index.title')
    </x-slot>

    <div class="t-settings-page">
        <x-admin::breadcrumbs name="settings.api_tokens" />

        <header class="t-page-header">
            <div class="t-page-header__copy">
                <h1 class="t-page-header__title">
                    @lang('admin::app.settings.api_tokens.index.title')
                </h1>
            </div>

            <div class="t-page-header__actions">
                @if (bouncer()->hasPermission('settings.user.api_tokens.create'))
                    <a
                        href="{{ route('admin.settings.api_tokens.create') }}"
                        class="t-btn t-btn--primary"
                        data-testid="api-tokens.create"
                    >
                        @lang('admin::app.settings.api_tokens.index.create-btn')
                    </a>
                @endif
            </div>
        </header>

        @if (session('api_token_plain_text'))
            <section class="t-section" data-testid="api-token-created">
                <p class="t-section__description">
                    @lang('admin::app.settings.api_tokens.index.token-created')
                </p>

                <input
                    type="text"
                    readonly
                    class="t-input mt-2 w-full"
                    value="{{ session('api_token_plain_text') }}"
                    data-testid="api-token-plain-text"
                >
            </section>
        @endif

        <div class="t-data-table-wrap">
            <table class="t-data-table">
                <thead>
                    <tr>
                        <th>@lang('admin::app.settings.api_tokens.index.name')</th>
                        <th>@lang('admin::app.settings.api_tokens.index.abilities')</th>
                        <th>@lang('admin::app.settings.api_tokens.index.created-at')</th>
                        <th>@lang('admin::app.settings.api_tokens.index.last-used')</th>
                        <th>@lang('admin::app.settings.api_tokens.index.expires-at')</th>
                        <th></th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($tokens as $token)
                        <tr data-testid="api-token-row">
                            <td>{{ $token->name }}</td>
                            <td>
                                {{ collect($token->abilities ?? [])->map(fn ($ability) => $abilityLabels[$ability] ?? $ability)->implode(', ') }}
                            </td>
                            <td>{{ $token->created_at?->toDateTimeString() }}</td>
                            <td>{{ $token->last_used_at?->toDateTimeString() ?? trans('admin::app.settings.api_tokens.index.never') }}</td>
                            <td>{{ $token->expires_at?->toDateTimeString() ?? trans('admin::app.settings.api_tokens.index.never') }}</td>
                            <td>
                                @if (bouncer()->hasPermission('settings.user.api_tokens.delete'))
                                    <form
                                        method="POST"
                                        action="{{ route('admin.settings.api_tokens.destroy', $token->id) }}"
                                    >
                                        @csrf
                                        @method('DELETE')

                                        <button
                                            type="submit"
                                            class="t-btn t-btn--secondary"
                                            data-testid="api-token.revoke"
                                        >
                                            @lang('admin::app.settings.api_tokens.index.revoke')
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">
                                @lang('admin::app.settings.api_tokens.index.empty')
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-admin::layouts>
