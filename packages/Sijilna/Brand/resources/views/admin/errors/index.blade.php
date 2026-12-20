<x-admin::layouts.anonymous>
    <!-- Page Title -->
    <x-slot:title>
        @lang("admin::app.errors.{$errorCode}.title")
    </x-slot>

    <!-- Error page Information -->
	<div class="flex min-h-[100vh] items-center justify-center bg-[var(--sijilna-surface-canvas)]">
        <div class="flex max-w-[745px] items-center gap-5">
            <div class="flex w-full flex-col gap-6">
                <img
                    src="{{ 
                        request()->cookie('dark_mode') 
                        ? \Sijilna\Brand\Brand::assetUrlPath('sijilna-wordmark'.(app()->getLocale() === 'ar' ? '-ar' : '').'-reversed.svg') 
                        : \Sijilna\Brand\Brand::assetUrlPath('sijilna-wordmark'.(app()->getLocale() === 'ar' ? '-ar' : '').'.svg') 
                    }}"
                    class="w-40 ltr:pr-16 rtl:pl-16"
                >

				<h1 class="sijilna-type-display text-[var(--sijilna-text-primary)]">
                    {{ $errorCode }}
                </h1>

                <div class="sijilna-type-body text-[var(--sijilna-text-primary)]">
                    @lang("admin::app.errors.{$errorCode}.description")
                </div>

                <div class="flex items-center gap-2.5">
                    <a
                        href="{{ url()->previous() }}"
                        class="sijilna-type-body cursor-pointer text-[var(--sijilna-link)] transition-all hover:text-[var(--sijilna-link-hover)] hover:underline"
                    >
                        @lang('admin::app.errors.go-back')
                    </a>

                    <span>
                        <svg xmlns="http://www.w3.org/2000/svg" width="6" height="7" viewBox="0 0 6 7" fill="none">
                            <circle cx="3" cy="3.5" r="3" class="fill-[var(--sijilna-text-muted)]"/>
                        </svg>
                    </span>

                    <a
                        href="{{ route('admin.dashboard.index') }}"
                        class="sijilna-type-body text-[var(--sijilna-link)] transition-all hover:text-[var(--sijilna-link-hover)] hover:underline"
                    >
                        @lang('admin::app.errors.dashboard')
                    </a>
                </div>

                <div class="sijilna-type-body text-[var(--sijilna-text-primary)]">
                    @lang('admin::app.errors.support', [
                        'link' => 'mailto:support@example.com',
                        'email' => 'support@example.com',
                        'class' => 'text-[var(--sijilna-link)] transition-all hover:text-[var(--sijilna-link-hover)] hover:underline',
                    ])
                </div>
            </div>

            <div class="w-full">
                <img class="sijilna-error-illustration" src="{{ vite()->asset('images/error.svg') }}" />
            </div>
        </div>
	</div>
</x-admin::layouts.anonymous>
