<x-admin::layouts.anonymous>
    <x-slot:title>
        @lang("admin::app.errors.{$errorCode}.title")
    </x-slot>

    <div class="t-error">
        <div class="t-error__inner">
            <div class="t-error__copy">
                <img
                    class="t-error__logo"
                    src="{{ request()->cookie('dark_mode')
                        ? \Sijilna\Brand\Brand::assetUrlPath('sijilna-wordmark'.(app()->getLocale() === 'ar' ? '-ar' : '').'-reversed.svg')
                        : \Sijilna\Brand\Brand::assetUrlPath('sijilna-wordmark'.(app()->getLocale() === 'ar' ? '-ar' : '').'.svg') }}"
                    alt="{{ config('app.name') }}"
                />

                <h1 class="t-error__code">{{ $errorCode }}</h1>

                <p class="t-text t-text--md t-text--secondary">
                    @lang("admin::app.errors.{$errorCode}.description")
                </p>

                <div class="t-error__links">
                    <a href="{{ url()->previous() }}" class="t-error__link">
                        @lang('admin::app.errors.go-back')
                    </a>

                    <span class="t-error__dot" aria-hidden="true">•</span>

                    <a href="{{ route('admin.dashboard.index') }}" class="t-error__link">
                        @lang('admin::app.errors.dashboard')
                    </a>
                </div>

                <p class="t-text t-text--sm t-text--secondary">
                    @lang('admin::app.errors.support', [
                        'link' => 'mailto:support@example.com',
                        'email' => 'support@example.com',
                        'class' => 't-error__link',
                    ])
                </p>
            </div>

            <div class="t-error__art">
                <img
                    class="t-error__illustration"
                    src="{{ vite()->asset('images/error.svg') }}"
                    alt=""
                />
            </div>
        </div>
    </div>
</x-admin::layouts.anonymous>
