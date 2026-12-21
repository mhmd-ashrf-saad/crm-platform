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

    <x-sijilna-ui::assets />

    <link
        rel="stylesheet"
        href="{{ route('sijilna.accent', ['v' => config('sijilna.accent_version', '0')]) }}"
    />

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

    {!! view_render_event('admin.layout.head') !!}
</head>

<body class="t-ui bg-[var(--sijilna-surface-canvas)] dark:bg-gray-950">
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

    @php
        $customJavascript = core()->getConfigData('general.content.custom_scripts.custom_javascript');
    @endphp

    @if (filled($customJavascript))
        <template id="sijilna-custom-javascript">{!! json_encode($customJavascript, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</template>

        <script type="text/javascript">
            (function () {
                var template = document.getElementById('sijilna-custom-javascript');

                if (! template) {
                    return;
                }

                var source = JSON.parse(template.innerHTML);
                var script = document.createElement('script');
                script.textContent = source;
                document.body.appendChild(script);
            })();
        </script>
    @endif
</body>

</html>
