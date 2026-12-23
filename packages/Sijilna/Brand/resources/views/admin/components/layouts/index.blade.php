<!DOCTYPE html>

<html
    class="{{ request()->cookie('dark_mode') ? 'dark' : '' }}"
    lang="{{ app()->getLocale() }}"
    dir="{{ in_array(app()->getLocale(), ['fa', 'ar']) ? 'rtl' : 'ltr' }}"
>

<head>

    {!! view_render_event('admin.layout.head.before') !!}

    <title>{{ $title }}</title>

    <meta charset="UTF-8">

    <meta
        http-equiv="X-UA-Compatible"
        content="IE=edge"
    >
    <meta
        http-equiv="content-language"
        content="{{ app()->getLocale() }}"
    >

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1"
    >
    <meta
        name="base-url"
        content="{{ url()->to('/') }}"
    >
    {{-- The zone every server-rendered date was formatted in, so a client-side date can be built in it too. --}}
    <meta
        name="app-timezone"
        content="{{ config('app.timezone') }}"
    >

    <meta
        name="currency"
        content="{{
            json_encode([
                'code' => config('app.currency'),
                'symbol' => core()->currencySymbol(config('app.currency'))])
            }}
        "
    >

    {{--
        Broadcasting settings for the javascript client, rendered only when a socket driver is
        fully configured. Nothing is baked into the asset bundle, so rotating a key or switching
        driver takes effect on the next page load; the values here are the ones a client must
        present to subscribe, never the application secret.
    --}}
    @if ($broadcasting = \Webkul\Admin\Services\NotificationDriver::clientConfig())
        <meta
            name="broadcasting"
            content="{{ json_encode($broadcasting) }}"
        >

        {{-- Echo and its websocket client are only fetched when there is a socket to open. --}}
        {{ vite()->set(['src/Resources/assets/js/echo.js']) }}
    @endif

    @stack('meta')

    {{--
        The design tokens, before anything that consumes them. Served from the
        brand package rather than compiled into the admin bundle (see
        BrandingServiceProvider::registerTokenStylesheet()), and versioned by the
        file's mtime plus a hash of any appended per-client palette, so an upgrade
        or a palette change cannot leave a client's browser on the old tokens.
        Bead crm-7qu.3.
    --}}
    <link
        rel="stylesheet"
        href="{{ route('sijilna.tokens', ['v' => config('sijilna.tokens_version', '0')]) }}"
    />

    {{
        vite()->set(['src/Resources/assets/css/app.css', 'src/Resources/assets/js/app.js'])
    }}

    <link
        href="{{ asset('fonts/web/fonts.css') }}"
        rel="stylesheet"
    />

    @if ($favicon = core()->getConfigData('general.general.admin_logo.favicon_image'))
        <link
            type="image/x-icon"
            href="{{ \Sijilna\Brand\Brand::storedUrlPath($favicon) }}"
            rel="shortcut icon"
            sizes="16x16"
        >
    @else
        <link
            type="image/x-icon"
            href="{{ \Sijilna\Brand\Brand::assetUrlPath('sijilna-mark-favicon.svg') }}"
            rel="shortcut icon"
            sizes="16x16"
        />
    @endif

    @php
        $brandColor = core()->getConfigData('general.settings.menu_color.brand_color') ?? config('sijilna.brand_color', '#0B3C5D');

        $uiRowHeight = (int) (auth('user')->user()?->ui_row_height ?? 32);

        if (! in_array($uiRowHeight, [32, 44], true)) {
            $uiRowHeight = 32;
        }
    @endphp

    @stack('styles')

    <x-sijilna-ui::assets />

    <link
        rel="stylesheet"
        href="{{ route('sijilna.accent', ['v' => config('sijilna.accent_version', '0')]) }}"
    />

    <style>
        :root {
            --brand-color: {{ $brandColor }};
            --sijilna-ui-row-height: {{ $uiRowHeight }}px;
        }

        /* Keyboard accessibility (crm-uk0): a skip link that only appears on focus, a
           focus ring visible in both themes, a ring on the icon paired with a focused
           peer checkbox/radio, and the inline edit pencil revealed on focus-within.
           The ring is doubled (white inner, brand outer) because --brand-color is a
           dark blue that disappears against the dark theme's background. */
        .skip-to-content{position:absolute;top:0;inset-inline-start:0;z-index:10010;background:var(--brand-color);color:#fff;padding:.5rem 1rem;border-radius:0 0 .375rem 0;transform:translateY(-150%)}
        .skip-to-content:focus{transform:none;outline:2px solid #fff;outline-offset:-4px}
        :focus-visible{outline:2px solid #fff;box-shadow:0 0 0 4px var(--brand-color);outline-offset:2px}
        input.peer:focus-visible+span,input.peer:focus-visible+i,input.peer:focus-visible+label{outline:2px solid #fff;box-shadow:0 0 0 4px var(--brand-color)}
        .group:focus-within .icon-edit{opacity:1}
        #main-content:focus{outline:none;box-shadow:none}


    </style>

    @if (filled($customCss = core()->getConfigData('general.content.custom_scripts.custom_css')))
        <template id="sijilna-custom-css">{!! json_encode($customCss, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</template>

        <script type="text/javascript">
            (function () {
                var template = document.getElementById('sijilna-custom-css');

                if (! template) {
                    return;
                }

                var style = document.createElement('style');
                style.textContent = JSON.parse(template.innerHTML);
                document.head.appendChild(style);
            })();
        </script>
    @endif

    {!! view_render_event('admin.layout.head.after') !!}
</head>

<body class="t-ui h-full bg-[var(--sijilna-surface-canvas)] font-inter dark:bg-gray-950">
    {!! view_render_event('admin.layout.body.before') !!}

    <a href="#main-content" class="skip-to-content">@lang('admin::app.common.skip-to-content')</a>

    <div
        id="app"
        class="h-full"
    >
        <!-- Flash Message Blade Component -->
        <x-admin::flash-group />

        <!-- Confirm Modal Blade Component -->
        <x-admin::modal.confirm />

        {!! view_render_event('admin.layout.content.before') !!}

        @php
            $showPoweredBy = (bool) core()->getConfigData('general.settings.footer.show');
            $drawerConfig = \Sijilna\Ui\Support\NavigationConfig::drawer();
            $drawerInitialWidth = $drawerConfig['collapsed'] ? 48 : $drawerConfig['width'];
        @endphp

        <div
            class="t-app-shell t-ui"
            ref="appLayout"
            style="--si-drawer-current: {{ $drawerInitialWidth }}px"
        >
            <!-- Page Header Blade Component -->
            <x-admin::layouts.header />

            <div class="t-app-body">
                <!-- Page Sidebar Blade Component -->
                <x-admin::layouts.sidebar.desktop :config="$drawerConfig" />

                <div class="t-app-content">
                    <!-- Page Content Blade Component -->
                    <main id="main-content" tabindex="-1" class="t-app-main {{ $showPoweredBy ? 't-app-main--with-footer' : '' }}">
                        {{ $slot }}
                    </main>

                    @if ($showPoweredBy)
                        <!-- Powered By -->
                        <footer class="t-app-footer">
                            <p>{!! core()->sanitizeHtml(core()->getConfigData('general.settings.footer.label')) !!}</p>
                        </footer>
                    @endif
                </div>
            </div>
        </div>

        {!! view_render_event('admin.layout.content.after') !!}
    </div>

    {!! view_render_event('admin.layout.body.after') !!}

    @stack('scripts')

    {!! view_render_event('admin.layout.vue-app-mount.before') !!}

    <script>
        (function () {
            const mountApp = () => window.app.mount("#app");
            const announceLayout = () => {
                document.dispatchEvent(new CustomEvent("sijilna:layout-mounted"));
            };

            if (document.readyState === "loading") {
                document.addEventListener("DOMContentLoaded", mountApp, { once: true });
                document.addEventListener("DOMContentLoaded", announceLayout, { once: true });
            } else {
                mountApp();
                announceLayout();
            }
        })();
    </script>

    {!! view_render_event('admin.layout.vue-app-mount.after') !!}
</body>

</html>
