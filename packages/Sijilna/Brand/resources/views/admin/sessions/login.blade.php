<x-admin::layouts.anonymous>
    <x-slot:title>
        @lang('admin::app.users.login.title')
    </x-slot>

    <div class="t-auth">
        <div class="t-auth__panel">
            <div class="t-auth__stack">
                <div class="t-auth__brand">
                    @if ($logo = core()->getConfigData('general.general.admin_logo.logo_image'))
                        <img
                            class="t-auth__logo"
                            src="{{ $logo === \Sijilna\Brand\Brand::PUBLISHED_LOGO_PATH && request()->cookie('dark_mode')
                                ? \Sijilna\Brand\Brand::assetUrlPath('sijilna-wordmark'.(app()->getLocale() === 'ar' ? '-ar' : '').'-reversed.svg')
                                : \Sijilna\Brand\Brand::storedUrlPath($logo) }}"
                            alt="{{ config('app.name') }}"
                        />
                    @else
                        <img
                            class="t-auth__logo"
                            src="{{ \Sijilna\Brand\Brand::assetUrlPath('sijilna-wordmark'.(app()->getLocale() === 'ar' ? '-ar' : '').(request()->cookie('dark_mode') ? '-reversed' : '').'.svg') }}"
                            alt="{{ config('app.name') }}"
                        />
                    @endif

                    <p class="t-auth__tagline">
                        {{ app()->getLocale() === 'ar' ? config('sijilna.tagline.ar') : config('sijilna.tagline.en') }}
                    </p>
                </div>

                <div class="t-auth__card">
                    {!! view_render_event('admin.sessions.login.form_controls.before') !!}

                    <x-admin::form :action="route('admin.session.store')">
                        <h1 class="t-auth__title">
                            @lang('admin::app.users.login.title')
                        </h1>

                        <div class="t-auth__fields">
                            <!-- Email -->
                            <x-admin::form.control-group class="t-auth__field">
                                <x-admin::form.control-group.label class="required t-auth__label">
                                    @lang('admin::app.users.login.email')
                                </x-admin::form.control-group.label>

                                <x-admin::form.control-group.control
                                    type="email"
                                    class="t-auth__input"
                                    id="email"
                                    name="email"
                                    rules="required|email"
                                    :label="trans('admin::app.users.login.email')"
                                    :placeholder="trans('admin::app.users.login.email')"
                                />

                                <x-admin::form.control-group.error control-name="email" />
                            </x-admin::form.control-group>

                            <!-- Password -->
                            <x-admin::form.control-group class="t-auth__password">
                                <x-admin::form.control-group.label class="required t-auth__label">
                                    @lang('admin::app.users.login.password')
                                </x-admin::form.control-group.label>

                                <x-admin::form.control-group.control
                                    type="password"
                                    class="t-auth__input"
                                    id="password"
                                    name="password"
                                    rules="required|min:6"
                                    :label="trans('admin::app.users.login.password')"
                                    :placeholder="trans('admin::app.users.login.password')"
                                />

                                <span
                                    class="icon-eye-hide t-auth__eye"
                                    onclick="switchVisibility()"
                                    id="visibilityIcon"
                                    role="presentation"
                                    tabindex="0"
                                >
                                </span>

                                <x-admin::form.control-group.error control-name="password" />
                            </x-admin::form.control-group>
                        </div>

                        <div class="t-auth__footer-row">
                            <a
                                class="t-auth__link"
                                href="{{ route('admin.forgot_password.create') }}"
                            >
                                @lang('admin::app.users.login.forget-password-link')
                            </a>

                            <button
                                class="primary-button t-auth__submit"
                                data-testid="login.submit"
                                aria-label="{{ trans('admin::app.users.login.submit-btn') }}"
                            >
                                @lang('admin::app.users.login.submit-btn')
                            </button>
                        </div>
                    </x-admin::form>

                    {!! view_render_event('admin.sessions.login.form_controls.after') !!}
                </div>

                <p class="t-auth__powered">
                    @lang('admin::app.components.layouts.powered-by.description')
                </p>
            </div>
        </div>

        <aside class="t-auth__aside" aria-hidden="true">
            <div class="t-auth__aside-inner">
                <span class="t-auth__aside-copy">
                    {{ app()->getLocale() === 'ar' ? config('sijilna.tagline.ar') : config('sijilna.tagline.en') }}
                </span>
            </div>
        </aside>
    </div>

    @push('scripts')
        <script>
            function switchVisibility() {
                let passwordField = document.getElementById("password");
                let visibilityIcon = document.getElementById("visibilityIcon");

                passwordField.type = passwordField.type === "password" ? "text" : "password";
                visibilityIcon.classList.toggle("icon-eye");
            }
        </script>
    @endpush
</x-admin::layouts.anonymous>
