<x-admin::layouts.anonymous>
    <x-slot:title>
        @lang('admin::app.users.reset-password.title')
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
                    {!! view_render_event('admin.sessions.reset-password.form_controls.before') !!}

                    <x-admin::form :action="route('admin.reset_password.store')">
                        <h1 class="t-auth__title">
                            @lang('admin::app.users.reset-password.title')
                        </h1>

                        <x-admin::form.control-group.control
                            type="hidden"
                            name="token"
                            :value="$token"
                        />

                        <div class="t-auth__fields">
                            <!-- Email -->
                            <x-admin::form.control-group class="t-auth__field">
                                <x-admin::form.control-group.label class="required t-auth__label">
                                    @lang('admin::app.users.reset-password.email')
                                </x-admin::form.control-group.label>

                                <x-admin::form.control-group.control
                                    type="email"
                                    class="t-auth__input"
                                    id="email"
                                    name="email"
                                    rules="required|email"
                                    :label="trans('admin::app.users.reset-password.email')"
                                    :placeholder="trans('admin::app.users.reset-password.email')"
                                />

                                <x-admin::form.control-group.error control-name="email" />
                            </x-admin::form.control-group>

                            <!-- Password -->
                            <x-admin::form.control-group class="t-auth__field">
                                <x-admin::form.control-group.label class="required t-auth__label">
                                    @lang('admin::app.users.reset-password.password')
                                </x-admin::form.control-group.label>

                                <x-admin::form.control-group.control
                                    type="password"
                                    class="t-auth__input"
                                    id="password"
                                    name="password"
                                    rules="required|min:6"
                                    :label="trans('admin::app.users.reset-password.password')"
                                    :placeholder="trans('admin::app.users.reset-password.password')"
                                    ref="password"
                                />

                                <x-admin::form.control-group.error control-name="password" />
                            </x-admin::form.control-group>

                            <!-- Confirm Password -->
                            <x-admin::form.control-group class="t-auth__field">
                                <x-admin::form.control-group.label class="required t-auth__label">
                                    @lang('admin::app.users.reset-password.confirm-password')
                                </x-admin::form.control-group.label>

                                <x-admin::form.control-group.control
                                    type="password"
                                    class="t-auth__input"
                                    id="password_confirmation"
                                    name="password_confirmation"
                                    rules="confirmed:@password"
                                    :label="trans('admin::app.users.reset-password.confirm-password')"
                                    :placeholder="trans('admin::app.users.reset-password.confirm-password')"
                                    ref="password"
                                />

                                <x-admin::form.control-group.error control-name="password_confirmation" />
                            </x-admin::form.control-group>
                        </div>

                        <div class="t-auth__footer-row">
                            <a
                                class="t-auth__link"
                                href="{{ route('admin.session.create') }}"
                            >
                                @lang('admin::app.users.reset-password.back-link-title')
                            </a>

                            <button class="primary-button t-auth__submit">
                                @lang('admin::app.users.reset-password.submit-btn')
                            </button>
                        </div>
                    </x-admin::form>

                    {!! view_render_event('admin.sessions.reset-password.form_controls.after') !!}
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
</x-admin::layouts.anonymous>
