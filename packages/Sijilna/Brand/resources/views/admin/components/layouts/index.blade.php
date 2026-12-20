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
    @endphp

    @stack('styles')

    <style>
        :root {
            --brand-color: {{ $brandColor }};
        }

        /* Keyboard accessibility (crm-uk0): a skip link that only appears on focus, a
           focus ring visible in both themes, a ring on the icon paired with a focused
           peer checkbox/radio, and the inline edit pencil revealed on focus-within.
           The ring is doubled (white inner, brand outer) because --brand-color is a
           dark blue that disappears against the dark theme's background. */
        .skip-to-content{position:absolute;top:0;inset-inline-start:0;z-index:10010;background:var(--brand-color);color:#fff;padding:.5rem 1rem;border-radius:0 0 .375rem 0;transform:translateY(-150%)}
        .skip-to-content:focus{transform:none;outline:2px solid #fff;outline-offset:-4px}
        :focus-visible{outline:2px solid #fff;box-shadow:0 0 0 4px var(--brand-color);outline-offset:2px}
        input.peer:focus-visible+span,input.peer:focus-visible+i{outline:2px solid #fff;box-shadow:0 0 0 4px var(--brand-color)}
        .group:focus-within .icon-edit{opacity:1}
        #main-content:focus{outline:none;box-shadow:none}

        @php echo core()->getConfigData('general.content.custom_scripts.custom_css'); @endphp
    </style>

    {!! view_render_event('admin.layout.head.after') !!}
</head>

<body class="h-full bg-[var(--sijilna-surface-canvas)] font-inter dark:bg-gray-950">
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

        <!-- Page Header Blade Component -->
        <x-admin::layouts.header />

        <div
            class="group/container {{ request()->cookie('sidebar_collapsed') ?? 0 ? 'sidebar-collapsed' : 'sidebar-not-collapsed' }} flex gap-4"
            ref="appLayout"
        >
            <!-- Page Sidebar Blade Component -->
            <x-admin::layouts.sidebar.desktop />

            @php
                /**
                 * The bar is fixed, so the content below reserves space for it.
                 * When it is switched off that reserve goes away too, otherwise
                 * every page keeps a strip of dead space at the bottom.
                 */
                $showPoweredBy = (bool) core()->getConfigData('general.settings.footer.show');
            @endphp

            <div class="flex min-h-[calc(100vh-62px)] max-w-full flex-1 flex-col bg-[var(--sijilna-surface-canvas)] pt-3 transition-all duration-300 dark:bg-gray-950">
                <!-- Page Content Blade Component -->
                <main id="main-content" tabindex="-1" class="px-4 {{ $showPoweredBy ? 'pb-[72px]' : 'pb-4' }} transition-all duration-300 lg:ltr:pl-[215px] lg:group-[.sidebar-collapsed]/container:ltr:pl-[85px] lg:rtl:pr-[215px] lg:group-[.sidebar-collapsed]/container:rtl:pr-[85px]">
                    {{ $slot }}
                </main>

                @if ($showPoweredBy)
                    <!-- Powered By -->
                    <div class="fixed bottom-0 left-0 right-0 z-1">
                        <div class="border-t bg-white py-5 text-center text-sm font-normal dark:border-gray-800 dark:bg-gray-900 dark:text-white max-md:py-3">
                            <p>{!! core()->sanitizeHtml(core()->getConfigData('general.settings.footer.label')) !!}</p>
                        </div>
                    </div>
                @endif
            </div>
        </div>

        {!! view_render_event('admin.layout.content.after') !!}
    </div>

    {!! view_render_event('admin.layout.body.after') !!}

    @stack('scripts')

    {!! view_render_event('admin.layout.vue-app-mount.before') !!}

    <script>
        /**
         * The application is mounted as soon as the document has been parsed, not on the `load`
         * event.
         *
         * Mounting last is still the rule -- every page pushes its app.component() calls into the
         * scripts stack above, and a component registered after mount() never renders -- but `load`
         * is not the event that guarantees it. `load` waits for every subresource (the Google Fonts
         * stylesheet, images, the preloaded logo) and the server-rendered Blade fields are
         * interactive the whole time. They are bound with `v-bind="field"`, so a value typed in
         * that window is written into a DOM node that the mount then re-renders from Vue's own
         * state: the value is silently discarded and the form reports the field as empty.
         *
         * `DOMContentLoaded` is both late enough and earlier. Deferred module scripts -- which is
         * what `app.js` (the `window.app` global) and every pushed scripts block compile to -- are
         * guaranteed to have run before it fires, and it fires without waiting for a single
         * subresource. See bead crm-b73.
         *
         * The `readyState` branch covers a document that reaches this point with parsing already
         * finished (a bfcache restore, for instance): waiting for an event that has already fired
         * would leave the page inert, so it mounts immediately instead.
         */
        (function () {
            const mountApp = () => window.app.mount("#app");

            if (document.readyState === "loading") {
                document.addEventListener("DOMContentLoaded", mountApp, { once: true });
            } else {
                mountApp();
            }
        })();
    </script>

    {!! view_render_event('admin.layout.vue-app-mount.after') !!}
</body>

</html>
