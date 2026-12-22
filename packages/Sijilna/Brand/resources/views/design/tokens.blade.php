@php
    /**
     * Sijilna UI kit reference — served at /sijilna/design/tokens behind the admin
     * session (BrandingServiceProvider::registerTokenReferencePage()).
     *
     * Blueprint §A.1 / §D.13: this page now documents the Twenty-clone kit the
     * rebuilt screens read (--t-* tokens, the .t-* components, the Arabic layer,
     * the per-client accent override and the row-height option). The --sijilna-*
     * Direction A palette map is legacy: it still drives the screens the clone has
     * not rebuilt yet and the legacy token stylesheet stays linked below so its
     * values remain visible side by side, but no rebuilt component reads it.
     *
     * Every value is read back from getComputedStyle() in the browser, never typed
     * into the markup: a missing or overridden token shows as a blank here instead
     * of failing silently in the product.
     */

    $tokenGroups = require base_path('packages/Sijilna/Brand/resources/views/design/token-groups.php');

    $kitTokenGroups = [
        'Surfaces' => ['--t-background-primary', '--t-background-secondary', '--t-background-tertiary', '--t-background-quaternary', '--t-background-inverted-primary', '--t-background-danger'],
        'Text' => ['--t-font-color-primary', '--t-font-color-secondary', '--t-font-color-tertiary', '--t-font-color-light', '--t-font-color-inverted', '--t-font-color-danger', '--t-font-color-on-accent'],
        'Borders' => ['--t-border-color-light', '--t-border-color-medium', '--t-border-color-strong', '--t-border-color-danger'],
        'Accent' => ['--t-accent-accent1', '--t-accent-accent3', '--t-accent-accent5', '--t-accent-accent9', '--t-accent-accent10', '--t-accent-accent12'],
        'Spacing' => ['--t-spacing-1', '--t-spacing-2', '--t-spacing-3', '--t-spacing-4', '--t-spacing-5', '--t-spacing-6', '--t-spacing-8'],
        'Radius' => ['--t-border-radius-xs', '--t-border-radius-sm', '--t-border-radius-md', '--t-border-radius-lg', '--t-border-radius-xl', '--t-border-radius-pill'],
        'Type' => ['--t-font-family', '--t-font-size-xxs', '--t-font-size-xs', '--t-font-size-sm', '--t-font-size-md', '--t-font-size-lg', '--t-font-size-xl'],
        'Motion' => ['--t-animation-duration-instant', '--t-animation-duration-fast', '--t-animation-duration-normal', '--t-animation-duration-slow'],
        'Geometry' => ['--sijilna-ui-row-height', '--sijilna-ui-header-height', '--sijilna-ui-toolbar-height', '--sijilna-ui-page-header-height', '--sijilna-ui-drawer-width', '--sijilna-ui-drawer-collapsed', '--sijilna-ui-side-panel-width', '--sijilna-ui-col-min', '--sijilna-ui-col-min-ar', '--sijilna-ui-col-min-money-ar'],
    ];

    $components = [
        'Buttons' => 'UiButton — .t-btn with --primary / --secondary / --tertiary / --danger and --sm / --lg',
        'Fields' => 'UiTextInput, UiSelect, UiTextarea, UiCombobox, UiDatePicker — .t-field / .t-input / .t-select / .t-textarea',
        'Card' => 'UiCard — .t-card (radius and shadow from --t-border-radius-md / --t-box-shadow-light)',
        'Tag' => 'UiTag — .t-tag with the 30 --t-tag-* pairs',
        'Datagrid' => 'SijilnaRecordTable — .t-datagrid (row 32, header 32, cell padding 8)',
        'Board' => 'RecordBoard — .t-record-board (column 200, padding-and-border 17)',
        'Shell' => 'UiAppShell — .t-app-shell / .t-app-header 48 / .t-top-bar 39 / .t-app-drawer 220 or 48',
        'Overlays' => 'UiModal, UiSidePanel, UiDropdown, UiCommandMenu — .t-modal, .t-side-panel, .t-dropdown, .t-command-menu',
    ];

    $arabicRules = [
        'Font: IBM Plex Sans Arabic is vendored as woff2 under public/sijilna-ui/fonts/plex-arabic and appended to Inter through --t-font-family.',
        'Floor: :lang(ar) raises --t-font-size-xxs/xs/sm to 1rem and --t-font-size-md to 1.125rem with weight 500, no letter-spacing.',
        'Logical properties only: inset-inline, padding-inline, margin-block; the two documented physical exceptions are the select chevron and the sidebar shadow.',
        'Tables: --sijilna-ui-col-min 104px in English, 128px in Arabic and 160px for date and money columns; Western digits in tables and money.',
        'Direction: mirror directional icons only (t-icon--directional); ArrowLeft/Right bindings swap by direction, never by key name.',
    ];
@endphp
<!DOCTYPE html>
<html
    lang="{{ app()->getLocale() }}"
    dir="{{ in_array(app()->getLocale(), ['fa', 'ar']) ? 'rtl' : 'ltr' }}"
>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sijilna design tokens — Ui kit reference</title>

    <link rel="stylesheet" href="{{ asset('sijilna-ui/build/ui.css') }}" />
    <link rel="stylesheet" href="{{ route('sijilna.accent', ['v' => config('sijilna.accent_version', '0')]) }}" />
    <link rel="stylesheet" href="{{ $stylesheet }}" />

    <style>
        body { margin: 0; background: var(--t-background-primary); color: var(--t-font-color-primary); font-family: var(--t-font-family); }
        .ref { max-width: 1120px; margin: 0 auto; padding: 32px 20px 64px; display: grid; gap: 28px; }
        .ref__head { display: grid; gap: 8px; }
        .ref__title { margin: 0; font-size: var(--t-font-size-xl); font-weight: var(--t-font-weight-semi-bold); }
        .ref__note { margin: 0; color: var(--t-font-color-secondary); font-size: var(--t-font-size-sm); line-height: 1.6; overflow-wrap: anywhere; }
        .ref__grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: 12px; }
        .ref__row { display: grid; gap: 4px; padding: 10px; border: 1px solid var(--t-border-color-light); border-radius: var(--t-border-radius-md); }
        .ref__name { font-size: var(--t-font-size-xs); color: var(--t-font-color-secondary); word-break: break-all; direction: ltr; unicode-bidi: isolate; overflow-wrap: anywhere; }
        .ref__value { font-size: var(--t-font-size-sm); font-variant-numeric: tabular-nums; direction: ltr; unicode-bidi: isolate; overflow-wrap: anywhere; }
        .ref__swatch { block-size: 20px; border-radius: var(--t-border-radius-sm); border: 1px solid var(--t-border-color-light); }
        .ref__panel { display: grid; gap: 12px; padding: 20px; border: 1px solid var(--t-border-color-light); border-radius: var(--t-border-radius-lg); }
        .ref__panel--dark { background: var(--t-background-primary); }
        .ref__list { margin: 0; padding-inline-start: 20px; display: grid; gap: 6px; font-size: var(--t-font-size-sm); line-height: 1.6; }
        .ref__demo { display: flex; flex-wrap: wrap; align-items: center; gap: 12px; }
        .ref__code { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: var(--t-font-size-xs); direction: ltr; unicode-bidi: isolate; overflow-wrap: anywhere; }
    </style>
</head>
<body class="t-ui">
    <div class="ref">
        <header class="ref__head">
            <h1 class="ref__title">Sijilna design tokens — Twenty kit reference</h1>
            <p class="ref__note">
                The rebuilt admin screens read <span class="ref__code">--t-*</span> from
                <span class="ref__code">packages/Sijilna/Ui/resources/assets/css/twenty-tokens.css</span>.
                The <span class="ref__code">--sijilna-*</span> Direction A palette map is legacy: it still
                drives the screens the clone has not rebuilt yet, and its stylesheet stays linked on this
                page so the two worlds can be compared, but no rebuilt component reads it.
            </p>
        </header>

        <section class="ref__head">
            <h2 class="ref__title">Tokens</h2>
            <p class="ref__note">Read from <span class="ref__code">getComputedStyle()</span> in each mode panel below.</p>
        </section>

        @foreach (['light' => 'Light', 'dark' => 'Dark'] as $mode => $label)
            <section class="ref__panel {{ $mode === 'dark' ? 'dark ref__panel--dark' : 'light' }}" data-mode="{{ $mode }}">
                <h2 class="ref__title">{{ $label }} mode</h2>

                @foreach ($tokenGroups as $group => $tokens)
                    <h3 class="ref__title">{{ $group }}</h3>
                    <div class="ref__grid">
                        @foreach ($tokens as $token)
                            <div class="ref__row">
                                <span class="ref__name">{{ $token }}</span>
                                <span class="ref__swatch" data-swatch="{{ $token }}"></span>
                                <span class="ref__value" data-value="{{ $token }}">—</span>
                            </div>
                        @endforeach
                    </div>
                @endforeach

                <h3 class="ref__title">Twenty kit tokens</h3>
                @foreach ($kitTokenGroups as $group => $tokens)
                    <h3 class="ref__title">{{ $group }}</h3>
                    <div class="ref__grid">
                        @foreach ($tokens as $token)
                            <div class="ref__row">
                                <span class="ref__name">{{ $token }}</span>
                                <span class="ref__swatch" data-swatch="{{ $token }}"></span>
                                <span class="ref__value" data-value="{{ $token }}">—</span>
                            </div>
                        @endforeach
                    </div>
                @endforeach
            </section>
        @endforeach

        <section class="ref__panel light">
            <h2 class="ref__title">Components</h2>
            <div class="ref__list">
                @foreach ($components as $name => $usage)
                    <div><strong>{{ $name }}</strong> — {{ $usage }}</div>
                @endforeach
            </div>

            <div class="ref__demo">
                <button type="button" class="t-btn t-btn--primary">Primary</button>
                <button type="button" class="t-btn t-btn--secondary">Secondary</button>
                <button type="button" class="t-btn t-btn--tertiary">Tertiary</button>
                <button type="button" class="t-btn t-btn--danger">Danger</button>
                <span class="t-tag">Tag</span>
            </div>

            <div class="ref__demo">
                <label class="t-field" style="inline-size: min(100%, 280px);">
                    <span class="t-field__label">UiTextInput</span>
                    <input class="t-input" type="text" placeholder="Placeholder">
                </label>
                <label class="t-field" style="inline-size: min(100%, 200px);">
                    <span class="t-field__label">UiSelect</span>
                    <select class="t-select"><option>Option</option></select>
                </label>
            </div>

            <div class="t-card" style="max-inline-size: 420px;">
                <strong>UiCard</strong>
                <p class="t-text t-text--sm t-text--secondary">Radius and shadow come from the tokens.</p>
            </div>
        </section>

        <section class="ref__panel light">
            <h2 class="ref__title">Arabic rules</h2>
            <ul class="ref__list">
                @foreach ($arabicRules as $rule)
                    <li>{{ $rule }}</li>
                @endforeach
            </ul>
        </section>

        @if (! empty($clientPalette['valid']))
            <section class="ref__panel light">
                <h2 class="ref__title">Per-client palette override</h2>
                <p class="ref__note">
                    This instance configures <code>SIJILNA_BRAND_PRIMARY_COLOR={{ $clientPalette['anchor'] }}</code>.
                    The derivation is computed in OKLCH from that single anchor, refuses the whole
                    derivation on a contrast failure, and is emitted as its own stylesheet appended
                    after <code>ui.css</code>: it writes <code>--t-accent-accent1..12</code> for the
                    rebuilt screens and appends the <code>--sijilna-primary-*</code> scale for the
                    screens the clone has not rebuilt yet. Neutral ramps and the
                    <code>--t-tag-*</code> pairs stay Twenty's.
                </p>

                <div class="ref__grid">
                    @foreach ($clientPalette['steps'] as $step => $hex)
                        <div class="ref__row">
                            <span class="ref__name">--sijilna-primary-{{ $step }}-rgb</span>
                            <span class="ref__swatch" data-hex="{{ $hex }}"></span>
                            <span class="ref__value">{{ $hex }}</span>
                        </div>
                    @endforeach
                </div>
            </section>
        @else
            <section class="ref__panel light">
                <h2 class="ref__title">Per-client accent override (white label)</h2>
                <p class="ref__note">
                    No per-client palette is configured on this instance — the shipped Twenty accent
                    ramp is in force. Setting <code>general.settings.menu_color.brand_color</code>
                    (seeded from <code>SIJILNA_BRAND_PRIMARY_COLOR</code>) derives
                    <code>--t-accent-accent1..12</code> from that one anchor and emits it after
                    <code>ui.css</code>; a contrast failure refuses the derivation.
                </p>
            </section>
        @endif

        <section class="ref__panel light">
            <h2 class="ref__title">Row height</h2>
            <p class="ref__note">
                One density by default: <span class="ref__code">--sijilna-ui-row-height</span> is 32px
                (Twenty's measured row). The per-user row-height setting raises it to 44px for the Arabic
                comfortable density; no component hard-codes a row height.
            </p>
        </section>
    </div>

    <script>
        (function () {
            document.querySelectorAll('[data-mode]').forEach(function (panel) {
                var style = window.getComputedStyle(panel);

                panel.querySelectorAll('[data-value]').forEach(function (node) {
                    var token = node.getAttribute('data-value');
                    var value = style.getPropertyValue(token).trim();

                    node.textContent = value || '(unset)';

                    var swatch = panel.querySelector('[data-swatch="' + token + '"]');

                    if (swatch && value) {
                        swatch.style.background = 'var(' + token + ')';
                    }
                });
            });
        })();
    </script>
</body>
</html>
