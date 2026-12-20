@php
    /**
     * The Sijilna lockup for this locale, served by the brand package's own
     * route. The built bundles (public/admin/build/**) are npm output, so the
     * core `vite()->asset('images/*logo.svg')` vendor artwork cannot be
     * replaced by editing them; this view copy is the override instead.
     */
    $sijilnaLocaleSuffix = app()->getLocale() === 'ar' ? '-ar' : '';

    /**
     * The bar is navy in both colour modes (--sijilna-header-bar), so the
     * reversed paper lockup is the light one too; the toggle swaps two files
     * that are the same mark.
     */
    $sijilnaLogoLight = \Sijilna\Brand\Brand::assetUrlPath('sijilna-wordmark'.$sijilnaLocaleSuffix.'-reversed.svg');

    $sijilnaLogoDark = $sijilnaLogoLight;
@endphp

<header class="sticky top-0 z-[10001] flex items-center justify-between gap-1 border-b border-[var(--sijilna-header-border)] bg-[var(--sijilna-header-bar)] px-4 py-2.5 transition-all">
    <!-- logo -->
    <div
        class="flex items-center gap-1.5 text-[var(--sijilna-header-text)]"
        data-sijilna-brand="{{ $sijilnaLogoLight }}"
        data-sijilna-brand-dark="{{ $sijilnaLogoDark }}"
        data-sijilna-dark-mode="{{ request()->cookie('dark_mode') ?? 0 }}"
    >
        <!-- Sidebar Menu -->
        <x-admin::layouts.sidebar.mobile />
        
        <a href="{{ route('admin.dashboard.index') }}">
            @if ($logo = core()->getConfigData('general.general.admin_logo.logo_image'))
                <img
                    class="h-10"
                    src="{{ $logo === \Sijilna\Brand\Brand::PUBLISHED_LOGO_PATH ? $sijilnaLogoLight : \Sijilna\Brand\Brand::storedUrlPath($logo) }}"
                    id="logo-image"
                    alt="{{ config('app.name') }}"
                />
            @else
                <img
                    class="h-10 max-sm:hidden"
                    src="{{ request()->cookie('dark_mode') ? $sijilnaLogoDark : $sijilnaLogoLight }}"
                    id="logo-image"
                    alt="{{ config('app.name') }}"
                />

                <img
                    class="h-10 sm:hidden"
                    src="{{ request()->cookie('dark_mode') ? $sijilnaLogoDark : $sijilnaLogoLight }}"
                    id="logo-image"
                    alt="{{ config('app.name') }}"
                />
            @endif
        </a>
    </div>

    <div class="flex items-center gap-1.5 max-md:hidden">
        <!-- Mega Search Bar -->
        @include('admin::components.layouts.header.desktop.mega-search')

        <!-- Quick Creation Bar -->
        @include('admin::components.layouts.header.quick-creation')
    </div>

    <div class="flex items-center gap-2.5 text-[var(--sijilna-header-text)]">
        <div class="text-[var(--sijilna-text-primary)] md:hidden">
            <!-- Mega Search Bar -->
            @include('admin::components.layouts.header.mobile.mega-search')
        </div>
        
        <!-- Notifications -->
        @include('admin::components.layouts.header.notifications')

        <!-- Dark mode -->
        <v-dark>
            <div class="flex">
                <span
                    class="{{ request()->cookie('dark_mode') ? 'icon-light' : 'icon-dark' }} p-1.5 rounded-md text-2xl cursor-pointer transition-all hover:bg-gray-100 dark:hover:bg-gray-950"
                ></span>
            </div>
        </v-dark>

        <div class="md:hidden">
            <!-- Quick Creation Bar -->
            @include('admin::components.layouts.header.quick-creation')
        </div>
        
        <!-- Admin profile -->
        <x-admin::dropdown position="bottom-{{ in_array(app()->getLocale(), ['fa', 'ar']) ? 'left' : 'right' }}">
            <x-slot:toggle>
                @php($user = auth()->guard('user')->user())

                @if ($user->image)
                    <button class="flex h-9 w-9 cursor-pointer overflow-hidden rounded-full hover:opacity-80 focus:opacity-80">
                        <img
                            src="{{ $user->image_url }}"
                            class="h-full w-full object-cover"
                        />
                    </button>
                @else
                    <button class="flex h-9 w-9 cursor-pointer items-center justify-center rounded-full bg-[var(--sijilna-surface-sunken)] font-semibold leading-6 text-[var(--sijilna-text-primary)]">
                        {{ substr($user->name, 0, 1) }}
                    </button>
                @endif
            </x-slot>

            <!-- Admin Dropdown -->
            <x-slot:content class="mt-2 border-t-0 !p-0">
                <div class="flex items-center gap-1.5 border border-x-0 border-b-gray-300 px-5 py-2.5 dark:border-gray-800">
                    @if ($logo = core()->getConfigData('general.general.admin_logo.logo_image'))
                        <img
                            src="{{ \Sijilna\Brand\Brand::storedUrlPath($logo) }}"
                            id="logo-image"
                            alt="{{ config('app.name') }}"
                            width="24"
                            height="24"
                        />
                    @else
                        <img
                            src="{{ request()->cookie('dark_mode') ? $sijilnaLogoDark : $sijilnaLogoLight }}"
                            id="logo-image"
                            alt="{{ config('app.name') }}"
                            width="24"
                            height="24"
                        />
                    @endif

                    <!-- Version -->
                    <p class="text-gray-400">
                        @lang('admin::app.layouts.app-version', ['version' => core()->version()])
                    </p>
                </div>

                <div class="grid gap-1 pb-2.5">
                    <a
                        class="cursor-pointer px-5 py-2 text-base text-gray-800 hover:bg-gray-100 dark:text-white dark:hover:bg-gray-950"
                        href="{{ route('admin.user.account.edit') }}"
                    >
                        @lang('admin::app.layouts.my-account')
                    </a>

                    <!--Admin logout-->
                    <x-admin::form
                        method="DELETE"
                        action="{{ route('admin.session.destroy') }}"
                        id="adminLogout"
                    >
                    </x-admin::form>

                    <a
                        class="cursor-pointer px-5 py-2 text-base text-gray-800 hover:bg-gray-100 dark:text-white dark:hover:bg-gray-950"
                        href="{{ route('admin.session.destroy') }}"
                        onclick="event.preventDefault(); document.getElementById('adminLogout').submit();"
                    >
                        @lang('admin::app.layouts.sign-out')
                    </a>
                </div>
            </x-slot>
        </x-admin::dropdown>
    </div>
</header>

@pushOnce('scripts')
    <script
        type="text/x-template"
        id="v-dark-template"
    >
        <div class="flex">
            <span
                class="cursor-pointer rounded-md p-1.5 text-2xl transition-all hover:bg-gray-100 dark:hover:bg-gray-950"
                :class="[isDarkMode ? 'icon-light' : 'icon-dark']"
                @click="toggle"
            ></span>
        </div>
    </script>

    <script type="module">
        app.component('v-dark', {
            template: '#v-dark-template',

            data() {
                /**
                 * The lockup URLs and the cookie value are read from the
                 * header element's data attributes so that no Blade echo sits
                 * inside this script block. The theme toggle writes these back
                 * onto #logo-image, which is exactly the case the config-based
                 * `general.general.admin_logo.logo_image` override cannot
                 * cover.
                 */
                const brandElement = document.querySelector('[data-sijilna-brand]');

                return {
                    isDarkMode: Number(brandElement?.dataset.sijilnaDarkMode ?? 0),

                    logo: brandElement?.dataset.sijilnaBrand ?? '',

                    dark_logo: brandElement?.dataset.sijilnaBrandDark ?? '',
                };
            },

            methods: {
                toggle() {
                    this.isDarkMode = parseInt(this.isDarkModeCookie()) ? 0 : 1;

                    var expiryDate = new Date();

                    expiryDate.setMonth(expiryDate.getMonth() + 1);

                    document.cookie = 'dark_mode=' + this.isDarkMode + '; path=/; expires=' + expiryDate.toGMTString();

                    document.documentElement.classList.toggle('dark', this.isDarkMode === 1);

                    if (this.isDarkMode) {
                        this.$emitter.emit('change-theme', 'dark');

                        document.getElementById('logo-image').src = this.dark_logo;
                    } else {
                        this.$emitter.emit('change-theme', 'light');

                        document.getElementById('logo-image').src = this.logo;
                    }
                },

                isDarkModeCookie() {
                    const cookies = document.cookie.split(';');

                    for (const cookie of cookies) {
                        const [name, value] = cookie.trim().split('=');

                        if (name === 'dark_mode') {
                            return value;
                        }
                    }

                    return 0;
                },
            },
        });
    </script>
@endPushOnce
