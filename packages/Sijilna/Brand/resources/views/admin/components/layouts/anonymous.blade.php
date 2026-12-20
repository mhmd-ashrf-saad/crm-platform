<!DOCTYPE html>

<html
    class="{{ request()->cookie('dark_mode') ? 'dark' : '' }}"
    lang="{{ app()->getLocale() }}"
    dir="{{ in_array(app()->getLocale(), ['fa', 'ar']) ? 'rtl' : 'ltr' }}"
>

<head>
    <title>{{ $title ?? '' }}</title>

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
    <meta
        name="currency-code"
        {{-- content="{{ core()->getCurrentCurrencyCode() }}" --}}
    >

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

    @if ($favicon = core()->getConfigData('general.design.admin_logo.favicon'))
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

        /* A.5 type roles for the anonymous surfaces. Arabic is set larger and
           heavier than Latin (brand floor 16px/500), so each role reads the
           -ar column when the document is Arabic; the values stay in the
           token layer (crm-7qu.13). */
        .sijilna-type-display{font-size:var(--sijilna-text-display-size);line-height:var(--sijilna-text-display-line-height);font-weight:var(--sijilna-text-display-weight)}
        .sijilna-type-body{font-size:var(--sijilna-text-body-size);line-height:var(--sijilna-text-body-line-height);font-weight:var(--sijilna-text-body-weight)}
        .sijilna-type-small{font-size:var(--sijilna-text-small-size);line-height:var(--sijilna-text-small-line-height);font-weight:var(--sijilna-text-small-weight)}
        :lang(ar) .sijilna-type-display{font-size:var(--sijilna-text-display-ar-size);line-height:var(--sijilna-text-display-ar-line-height);font-weight:var(--sijilna-text-display-ar-weight)}
        :lang(ar) .sijilna-type-body{font-size:var(--sijilna-text-body-ar-size);line-height:var(--sijilna-text-body-ar-line-height);font-weight:var(--sijilna-text-body-ar-weight)}
        :lang(ar) .sijilna-type-small{font-size:var(--sijilna-text-small-ar-size);line-height:var(--sijilna-text-small-ar-line-height);font-weight:var(--sijilna-text-small-ar-weight)}

        @php echo core()->getConfigData('general.content.custom_scripts.custom_css'); @endphp
    </style>

    {!! view_render_event('admin.layout.head') !!}
</head>

<body class="bg-[var(--sijilna-surface-canvas)] dark:bg-gray-950">
    {!! view_render_event('admin.layout.body.before') !!}

    <div id="app">
        <!-- Flash Message Blade Component -->
        <x-admin::flash-group />

        {!! view_render_event('admin.layout.content.before') !!}

        <!-- Page Content Blade Component -->
        {{ $slot }}

        {!! view_render_event('admin.layout.content.after') !!}
    </div>

    {!! view_render_event('admin.layout.body.after') !!}

    @stack('scripts')

    {!! view_render_event('admin.layout.vue-app-mount.before') !!}

    <script>
        /**
         * Mounted on `DOMContentLoaded` rather than on `load`, for the same reason as the admin
         * layout (`index.blade.php` in this directory): `load` waits for the Google Fonts
         * stylesheet and every image, while the server-rendered fields are already interactive and
         * bound with `v-bind`, so anything typed before the mount is discarded when Vue re-renders
         * the node. On this page that is the login form's own email and password fields.
         *
         * Deferred module scripts -- the `app.js` bundle that creates `window.app`, and every
         * component block a page pushes below -- have all run by the time `DOMContentLoaded`
         * fires, so mounting there is as late as it needs to be and earlier than `load`. See bead
         * crm-b73.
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

    <script type="text/javascript">
        @php echo core()->getConfigData('general.content.custom_scripts.custom_javascript'); @endphp
    </script>
</body>

</html>
