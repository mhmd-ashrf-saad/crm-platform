<x-admin::layouts.anonymous>
    <!-- Page Title -->
    <x-slot:title>
        @lang('admin::app.users.forget-password.create.page-title')
    </x-slot>

    <div class="flex min-h-[100vh] flex-col items-center justify-center gap-10">
        <div class="flex flex-col items-center gap-5">
            <!-- Logo -->
            @if ($logo = core()->getConfigData('general.general.admin_logo.logo_image'))
                <img
                    class="h-10 w-[110px]"
                    src="{{ $logo === \Sijilna\Brand\Brand::PUBLISHED_LOGO_PATH && request()->cookie('dark_mode')
                        ? \Sijilna\Brand\Brand::assetUrlPath('sijilna-wordmark'.(app()->getLocale() === 'ar' ? '-ar' : '').'-reversed.svg')
                        : \Sijilna\Brand\Brand::storedUrlPath($logo) }}"
                    alt="{{ config('app.name') }}"
                />
            @else
                <img
                    class="w-max"
                    src="{{ \Sijilna\Brand\Brand::assetUrlPath('sijilna-wordmark'.(app()->getLocale() === 'ar' ? '-ar' : '').(request()->cookie('dark_mode') ? '-reversed' : '').'.svg') }}"
                    alt="{{ config('app.name') }}"
                />
            @endif

            <div class="flex min-w-[300px] flex-col rounded-[var(--sijilna-radius-lg)] border border-[var(--sijilna-border-subtle)] bg-[var(--sijilna-surface-card)] shadow-elevation-2">
                {!! view_render_event('admin.sessions.forgor_password.form_controls.before') !!}

                <!-- Forget Password Form -->
                <x-admin::form :action="route('admin.forgot_password.store')">
                    <div class="p-4">
                        <h1 class="sijilna-type-display text-[var(--sijilna-text-primary)]">
                            @lang('admin::app.users.forget-password.create.title')
                        </h1>
                    </div>

                    <div class="border-y p-4 dark:border-gray-800">
                        <!-- Registered Email -->
                        <x-admin::form.control-group>
                            <x-admin::form.control-group.label class="required">
                                @lang('admin::app.users.forget-password.create.email')
                            </x-admin::form.control-group.label>

                            <x-admin::form.control-group.control
                                type="email"
                                class="w-[254px] max-w-full"
                                id="email"
                                name="email"
                                rules="required|email"
                                :value="old('email')"
                                :label="trans('admin::app.users.forget-password.create.email')"
                                :placeholder="trans('admin::app.users.forget-password.create.email')"
                            />

                            <x-admin::form.control-group.error control-name="email" />
                        </x-admin::form.control-group>
                    </div>

                    <div class="flex items-center justify-between p-4">
                        <!-- Back to Sign In link -->
                        <a
                            class="sijilna-type-body cursor-pointer text-[var(--sijilna-link)] hover:text-[var(--sijilna-link-hover)]"
                            href="{{ route('admin.session.create') }}"
                        >
                            @lang('admin::app.users.forget-password.create.sign-in-link')
                        </a>

                        <!-- Form Submit Button -->
                        <button
                            class="primary-button">
                            @lang('admin::app.users.forget-password.create.submit-btn')
                        </button>
                    </div>
                </x-admin::form>

                {!! view_render_event('admin.sessions.forgor_password.form_controls.after') !!}
            </div>
        </div>

        <!-- Powered By -->
        <div class="sijilna-type-small text-[var(--sijilna-text-secondary)]">
            @lang('admin::app.components.layouts.powered-by.description')
        </div>
    </div>
</x-admin::layouts.anonymous>
