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

    @stack('meta')

    {{-- The public form keeps its configured colours in light; the token sheet is linked under the dark cookie so it can take the dark palette. --}}
    @if (request()->cookie('dark_mode'))
        <link
            rel="stylesheet"
            href="{{ route('sijilna.tokens', ['v' => config('sijilna.tokens_version', '0')]) }}"
        />
    @endif

    {{
        vite()->set(['src/Resources/assets/css/app.css', 'src/Resources/assets/js/app.js'], 'webform')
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

    @stack('styles')

    <style>
        {!! core()->getConfigData('general.content.custom_scripts.custom_css') !!}
    </style>

    {!! view_render_event('webform.layout.head') !!}
</head>

<body class="dark:bg-gray-950">
    {!! view_render_event('webform.layout.body.before') !!}

    <div id="app">
        <!-- Flash Message Blade Component -->
        <x-web_form::flash-group />

        {!! view_render_event('webform.layout.content.before') !!}

        <!-- Page Content Blade Component -->
        {{ $slot }}

        {!! view_render_event('webform.layout.content.after') !!}
    </div>

    {!! view_render_event('webform.layout.body.after') !!}

    @stack('scripts')

    {!! view_render_event('webform.layout.vue-app-mount.before') !!}

    <script>
        /**
         * Load event, the purpose of using the event is to mount the application
         * after all of our Vue components which is present in blade file have
         * been registered in the app. No matter what app.mount() should be
         * called in the last.
         */
        window.addEventListener("load", function(event) {
            app.mount("#app");
        });
    </script>

    {!! view_render_event('webform.layout.vue-app-mount.after') !!}

    <script type="text/javascript">
        {!! core()->getConfigData('general.content.custom_scripts.custom_javascript') !!}
    </script>
</body>

</html>
