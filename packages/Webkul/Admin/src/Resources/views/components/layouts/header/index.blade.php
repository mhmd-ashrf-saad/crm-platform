<header class="t-app-header" role="banner">
    <div class="t-app-header__brand">
        <div class="t-app-header__menu">
            <x-admin::layouts.sidebar.mobile />
        </div>

        <a href="{{ route('admin.dashboard.index') }}" class="t-app-brand">
            @if ($logo = core()->getConfigData('general.general.admin_logo.logo_image'))
                <img
                    class="t-app-brand__logo"
                    src="{{ Storage::url($logo) }}"
                    alt="{{ config('app.name') }}"
                />
            @else
                <img
                    class="t-app-brand__logo t-app-brand__logo--light"
                    data-testid="header.logo"
                    src="{{ vite()->asset('images/logo.svg') }}"
                    id="logo-image"
                    alt="{{ config('app.name') }}"
                />

                <img
                    class="t-app-brand__logo t-app-brand__logo--dark"
                    src="{{ vite()->asset('images/dark-logo.svg') }}"
                    alt="{{ config('app.name') }}"
                />
            @endif
        </a>
    </div>

    <div class="t-app-header__center">
        <!-- Mega Search Bar (CommandMenu island, slice 1b) -->
        @include('admin::components.layouts.header.desktop.mega-search')

        <!-- Quick Creation Bar -->
        @include('admin::components.layouts.header.quick-creation')
    </div>

    <div class="t-app-header__actions">
        <div class="t-app-header__mobile-search">
            <!-- Mega Search Bar (mobile CommandMenu trigger, slice 1b) -->
            @include('admin::components.layouts.header.mobile.mega-search')
        </div>

        <!-- Notifications -->
        @include('admin::components.layouts.header.notifications')

        <!-- Dark mode -->
        <x-sijilna-ui::island
            name="theme-toggle"
            :config="\Sijilna\Ui\Support\NavigationConfig::themeToggle()"
        />

        <div class="t-app-header__mobile-quick">
            <!-- Quick Creation Bar (mobile) -->
            @include('admin::components.layouts.header.quick-creation')
        </div>

        <!-- Admin profile -->
        <x-sijilna-ui::island
            name="profile-menu"
            :config="\Sijilna\Ui\Support\NavigationConfig::profileMenu()"
        />
    </div>
</header>
