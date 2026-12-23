<x-admin::layouts>
    <x-slot:title>
        @lang('admin::app.settings.api_tokens.create.title')
    </x-slot>

    <div class="t-settings-page">
        <x-admin::breadcrumbs name="settings.api_tokens.create" />

        <header class="t-page-header">
            <div class="t-page-header__copy">
                <h1 class="t-page-header__title">
                    @lang('admin::app.settings.api_tokens.create.title')
                </h1>
            </div>

            <div class="t-page-header__actions">
                <a
                    href="{{ route('admin.settings.api_tokens.index') }}"
                    class="t-btn t-btn--secondary"
                >
                    @lang('admin::app.settings.api_tokens.create.back-btn')
                </a>
            </div>
        </header>

        <form
            method="POST"
            action="{{ route('admin.settings.api_tokens.store') }}"
            class="t-section flex flex-col gap-4"
        >
            @csrf

            @if ($errors->any())
                <ul class="text-sm text-red-600">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            @endif

            <div>
                <label for="name" class="mb-1 block text-sm font-medium">
                    @lang('admin::app.settings.api_tokens.create.name')
                </label>

                <input
                    id="name"
                    name="name"
                    type="text"
                    value="{{ old('name') }}"
                    maxlength="255"
                    required
                    class="t-input w-full"
                    placeholder="@lang('admin::app.settings.api_tokens.create.name-placeholder')"
                >
            </div>

            <fieldset>
                <legend class="mb-1 text-sm font-medium">
                    @lang('admin::app.settings.api_tokens.create.abilities')
                </legend>

                <p class="mb-2 text-sm text-gray-600 dark:text-gray-400">
                    @lang('admin::app.settings.api_tokens.create.abilities-info')
                </p>

                <div class="flex flex-col gap-2">
                    @foreach ($abilities as $ability => $label)
                        <label class="flex items-center gap-2">
                            <input
                                type="checkbox"
                                name="abilities[]"
                                value="{{ $ability }}"
                                @checked(in_array($ability, (array) old('abilities', []), true))
                            >
                            <span>{{ $label }}</span>
                        </label>
                    @endforeach
                </div>
            </fieldset>

            <div>
                <label for="expires_in_days" class="mb-1 block text-sm font-medium">
                    @lang('admin::app.settings.api_tokens.create.expires-in')
                </label>

                <select id="expires_in_days" name="expires_in_days" class="t-input">
                    <option value="">@lang('admin::app.settings.api_tokens.create.never')</option>

                    @foreach ($expiryOptions as $days => $label)
                        <option
                            value="{{ $days }}"
                            @selected((string) old('expires_in_days') === (string) $days)
                        >
                            {{ $label }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <button type="submit" class="t-btn t-btn--primary">
                    @lang('admin::app.settings.api_tokens.create.save-btn')
                </button>
            </div>
        </form>
    </div>
</x-admin::layouts>
