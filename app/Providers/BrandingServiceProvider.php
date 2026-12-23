<?php

namespace App\Providers;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Sijilna\Brand\Brand;
use Sijilna\Brand\PrimaryScale;

/**
 * Applies the Sijilna brand to user-facing surfaces without editing a single
 * core file under packages/Webkul.
 *
 * The brand resources live in packages/Sijilna/Brand; only this thin provider
 * sits in app/Providers so that no composer manifest change (and therefore no
 * lock churn, no network) is needed. See packages/Sijilna/Brand/README.md.
 *
 * It is registered last in bootstrap/providers.php, so its boot() runs after
 * every Webkul provider and its route/view/config overrides win.
 */
class BrandingServiceProvider extends ServiceProvider
{
    /**
     * Cache key the core ImageCacheController warms for its logo.
     */
    protected const VENDOR_LOGO_CACHE_KEY = 'sijilna-logo';

    /**
     * The design-token stylesheet, relative to the brand package's asset directory.
     */
    protected const TOKENS_STYLESHEET = 'css/sijilna-tokens.css';

    /**
     * The URI the token stylesheet is served on.
     */
    protected const TOKENS_URI = 'sijilna/assets/sijilna-tokens.css';

    /**
     * The URI the per-client Twenty accent stylesheet is served on (blueprint §G.4).
     */
    protected const ACCENT_URI = 'sijilna/assets/sijilna-accent.css';

    /**
     * The URI of the token reference page (admin session required).
     */
    protected const TOKENS_REFERENCE_URI = 'sijilna/design/tokens';

    /**
     * Bootstrap the branding overrides.
     */
    public function boot(): void
    {
        $brandPath = $this->brandPath();

        $this->loadBrandConstants();
        $this->resolveClientBrand();
        $this->disableVendorInstallTelemetry();
        $this->publishBrandRasterAssets($brandPath);
        $this->applyBrandConfigDefaults();
        $this->overrideFooterCredit();
        $this->overrideHelpSupportConfig();
        $this->publishBrandStrings();
        $this->prependBrandViewNamespaces($brandPath);
        $this->registerBrandAssetRoute($brandPath);
        $this->registerTokenStylesheet($brandPath);
        $this->registerAccentStylesheet();
        $this->registerTokenReferencePage($brandPath);
        $this->replaceVendorLogoRoute($brandPath);
        $this->forceHttpsScheme();
    }

    /**
     * Force https for URLs generated behind the Cloudflare Tunnel.
     *
     * The tunnel terminates TLS at Cloudflare's edge and forwards plain HTTP to
     * nginx (see deploy/docker-compose.yml), so url() can render `http://...` and browsers block it as mixed content.
     * Proxy trust in bootstrap/app.php resolves scheme/IP from forwarded headers; APP_FORCE_HTTPS stays for deployments where X-Forwarded-Proto never arrives.
     *
     * GATED ON AN EXPLICIT FLAG, default off: `make serve` runs this checkout on
     * http://127.0.0.1:8000, where forcing https would point every generated URL
     * at a scheme nothing is listening on. Only a deployment that sets
     * APP_FORCE_HTTPS=true in .env (see deploy/.env.deploy.example) is affected.
     */
    protected function forceHttpsScheme(): void
    {
        if (! filter_var(config('sijilna.force_https', false), FILTER_VALIDATE_BOOL)) {
            return;
        }

        URL::forceScheme('https');
    }

    /**
     * Remove the vendor's post-install telemetry listener.
     *
     * `packages/Webkul/Installer/src/Providers/InstallerServiceProvider.php:38`
     * registers the event's only listener:
     *
     *     Event::listen('sijilna.installed', 'Webkul\Installer\Listeners\Installer@installed');
     *
     * and that listener (`packages/Webkul/Installer/src/Listeners/Installer.php:29-52`)
     * POSTs the site domain, the installing administrator's email and name, and a
     * country code to the vendor updates endpoint on every
     * successful install. The operator decision is that no such ping is sent at
     * all, and no core file may be edited to achieve it, so the listener is
     * forgotten here instead.
     *
     * ORDERING, NOT LUCK: this provider is appended last in
     * `bootstrap/providers.php`, so `boot()` runs after every Webkul provider
     * and InstallerServiceProvider has already registered the listener. Deleting
     * this call re-enables the vendor data collection — do not remove it without
     * a replacement; `tests/Feature/VendorTelemetryTest.php` is the durable
     * guard that fails if an upstream `2.2` merge restores the listener.
     *
     * `Event::forget()` drops the listener bound to this exact event name. The
     * unrelated wildcard listener in
     * `packages/Webkul/Automation/src/Providers/WorkflowServiceProvider.php:20`
     * is deliberately left alone: it listens to every event, and it ignores
     * `sijilna.installed` because that name is not a `workflows.trigger_entities`
     * event.
     */
    protected function disableVendorInstallTelemetry(): void
    {
        Event::forget('sijilna.installed');
    }

    /**
     * Register the brand package's artisan command.
     */
    public function register(): void
    {
        if (! $this->app->runningInConsole()) {
            return;
        }

        $command = $this->brandPath().'/src/Console/Commands/BrandCommand.php';

        if (! is_file($command)) {
            return;
        }

        /**
         * The brand package is not a composer package (see README.md), so its
         * files are loaded explicitly before the container resolves the class.
         */
        $this->loadBrandConstants();

        require_once $command;

        $class = 'Sijilna\Brand\Console\Commands\BrandCommand';

        if (class_exists($class)) {
            $this->commands([$class]);
        }
    }

    /**
     * Absolute path to the brand package, verified to exist.
     */
    protected function brandPath(): string
    {
        $path = dirname(__DIR__, 2).'/packages/Sijilna/Brand';

        if (! is_dir($path)) {
            Log::warning('Sijilna branding: brand package directory is missing.', ['path' => $path]);
        }

        return $path;
    }

    /**
     * Load the brand package's constant-bearing classes, Brand and PrimaryScale.
     *
     * The package has no composer PSR-4 entry — see README.md for why — so both
     * files are required explicitly at boot for web and console alike.
     */
    protected function loadBrandConstants(): void
    {
        foreach ([$this->brandPath().'/src/Brand.php', $this->brandPath().'/src/PrimaryScale.php'] as $file) {
            if (is_file($file)) {
                require_once $file;
            }
        }
    }

    /**
     * Change the rendered footer credit default.
     *
     * SystemConfig::getDefaultConfig() drops the leading segment of the field
     * code and consults that config key, so the field
     * `general.settings.footer.label` falls back to `settings.footer.label`.
     * That key is unset upstream, which is why the vendor default in
     * Admin/Config/core_config.php renders. Setting it here changes the
     * rendered footer with no database row and no core edit.
     *
     * A `general.settings.footer.label` core_config row, when present, still
     * takes precedence — `php artisan sijilna:brand` seeds it.
     */
    protected function overrideFooterCredit(): void
    {
        /*
         * Both the house credit and a white-labelled client's product name are
         * plain text (crm-xj8): the validated name carries no markup, and the
         * house credit's hyperlink was removed by operator request.
         */
        $credit = config('sijilna.footer_credit')
            ?? (class_exists(Brand::class)
                ? Brand::FOOTER_CREDIT
                : 'مدعوم من Sijilna.');

        config([
            'settings.footer.label' => $credit,
        ]);
    }

    /**
     * Publish the brand's raster marks to the `public` disk.
     *
     * `DashboardController::getLogoDataUri()` reads the configured
     * `general.general.admin_logo.logo_image`, base64-encodes the file and hands
     * dompdf a data URI, so the generated dashboard report only carries the
     * brand when that path exists on the `public` disk. Publishing is the last
     * step the PDF needed: without it the report rendered with no logo and no
     * product name anywhere in the blade.
     *
     * IDEMPOTENT BY CONTENT, not by existence: the stored bytes are compared,
     * so a version bump of the PNG replaces it on the next boot and an unchanged
     * file is never rewritten. The whole publish is wrapped because a read-only
     * or absent storage directory must degrade to the pre-existing behaviour
     * (the PDF renders no logo, and the configured path simply 404s) rather than
     * break every page load with a filesystem exception.
     */
    protected function publishBrandRasterAssets(string $brandPath): void
    {
        if (! class_exists(Brand::class)) {
            return;
        }

        $assets = [
            Brand::LOGO_SOURCE => Brand::PUBLISHED_LOGO_PATH,
            Brand::FAVICON_SOURCE => Brand::PUBLISHED_FAVICON_PATH,
        ];

        try {
            $disk = Storage::disk('public');
        } catch (\Throwable $e) {
            Log::warning('Sijilna branding: the public storage disk is unavailable, so no brand raster was published.', [
                'error' => $e->getMessage(),
            ]);

            return;
        }

        foreach ($assets as $source => $target) {
            $from = $brandPath.'/resources/assets/'.$source;

            if (! is_file($from)) {
                continue;
            }

            try {
                $contents = (string) file_get_contents($from);

                if ($disk->exists($target) && $disk->get($target) === $contents) {
                    continue;
                }

                $disk->put($target, $contents);
            } catch (\Throwable $e) {
                Log::warning('Sijilna branding: could not publish a brand raster to the public disk.', [
                    'source' => $source,
                    'target' => $target,
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }

    /**
     * Set the brand values for config-backed surfaces that have none upstream.
     *
     * `SystemConfig::getConfigData()` looks for a `core_config` row first and
     * then falls through to `getDefaultConfig()`, which DROPS THE FIRST SEGMENT
     * of the field code and consults that config key:
     *
     *     general.general.admin_logo.logo_image  ->  general.admin_logo.logo_image
     *     general.settings.menu_color.brand_color ->  settings.menu_color.brand_color
     *
     * so these are the keys that must be set; the full dotted form is a silent
     * no-op. A `core_config` row, when one exists, still wins — the operator's
     * Settings screen and `php artisan sijilna:brand` both write rows.
     *
     *  - `settings.menu_color.brand_color`: unset upstream, so the core field
     *    default `#0E90D9` (the legacy upstream blue) was what `--brand-color` rendered on
     *    every admin page, including the login screen.
     *  - `general.admin_logo.logo_image`: unset, so the dashboard PDF rendered no
     *    logo at all. It is also read by the header, the mobile sidebar and the
     *    session blades, which then render this published raster instead of the
     *    dark-mode-aware SVG lockups.
     *  - `general.admin_logo.favicon_image`: unset, so the admin and web-form
     *    layouts fell back to the package's SVG while the Settings field that
     *    writes this key accepted only raster formats.
     */
    protected function applyBrandConfigDefaults(): void
    {
        $color = config('sijilna.brand_color') ?? (class_exists(Brand::class) ? Brand::PRIMARY_COLOR : '#0B3C5D');

        config([
            'settings.menu_color.brand_color' => $color,
            'general.admin_logo.logo_image' => config('sijilna.logo_path') ?? (class_exists(Brand::class) ? Brand::PUBLISHED_LOGO_PATH : 'sijilna/sijilna-wordmark-1024.png'),
            'general.admin_logo.favicon_image' => config('sijilna.favicon_path') ?? (class_exists(Brand::class) ? Brand::PUBLISHED_FAVICON_PATH : 'sijilna/sijilna-favicon-48.png'),
        ]);
    }

    /**
     * Resolve the per-client white-label values from `config/sijilna.php`
     * (the `SIJILNA_BRAND_*` environment variables) and publish the resolved
     * set where the existing brand layer already reads it (crm-xj8).
     *
     * Validation and the house fallbacks live in
     * `Brand::resolveClientBrand()`; this method only feeds it the raw
     * config plus a `public`-disk existence check and logs one warning per
     * rejected field. With nothing configured the resolved set is exactly
     * the house brand: every `sijilna.*` key below then holds the same
     * value the constants held before this surface existed, and a stored
     * `core_config` row (the Settings screen, or `sijilna:brand`) still
     * wins over these config defaults on the surfaces that read rows.
     *
     * A configured product name also becomes `app.name`, so mail From
     * names, page titles and the other `config('app.name')` surfaces carry
     * the client name without a second variable to keep in step.
     */
    protected function resolveClientBrand(): void
    {
        if (! class_exists(Brand::class)) {
            return;
        }

        $raw = (array) config('sijilna', []);

        $resolved = Brand::resolveClientBrand($raw, function (string $path): bool {
            try {
                return Storage::disk('public')->exists($path);
            } catch (\Throwable) {
                return false;
            }
        });

        if ($resolved['primary_color_custom']) {
            $palette = PrimaryScale::resolve($resolved['primary_color']);

            if (! $palette['valid']) {
                $resolved['warnings'] = array_merge($resolved['warnings'], $palette['warnings']);
                $resolved['primary_color'] = Brand::PRIMARY_COLOR;
                $resolved['primary_color_custom'] = false;
            }
        }

        foreach ($resolved['warnings'] as $warning) {
            Log::warning('Sijilna branding: a configured brand value was rejected and the house value kept.', ['warning' => $warning]);
        }

        config([
            'sijilna.name' => $resolved['name'] ?? Brand::NAME,
            'sijilna.name_ar' => $resolved['name_ar'] ?? $resolved['name'] ?? Brand::NAME,
            'sijilna.name_custom' => $resolved['name'] !== null,
            'sijilna.brand_color' => $resolved['primary_color'],
            'sijilna.brand_color_custom' => $resolved['primary_color_custom'],
            'sijilna.logo_path' => $resolved['logo_path'],
            'sijilna.logo_custom' => $resolved['logo_custom'],
            'sijilna.favicon_path' => $resolved['favicon_path'],
            'sijilna.favicon_custom' => $resolved['favicon_custom'],
            'sijilna.tagline_en' => $resolved['tagline_en'],
            'sijilna.tagline_ar' => $resolved['tagline_ar'],
            'sijilna.footer_credit' => $resolved['name'] !== null ? 'مدعوم من '.$resolved['name'].'.' : null,
        ]);

        if ($resolved['name'] !== null) {
            config(['app.name' => $resolved['name']]);
        }
    }

    /**
     * Replace the Help & Resources link set.
     *
     * The page reads `config('support')` through HelpController, and its card
     * labels and URLs are all rendered, so this config key is the whole link
     * surface. Operator decision 2 deletes the support, documentation,
     * extensions, API-docs, forum and video cards rather than re-pointing them
     * at URLs that were never chosen, so only the self-hosted deployment card
     * survives and it falls back to the approved root domain.
     *
     * The installer ships no such config file, so this is the only surface.
     */
    protected function overrideHelpSupportConfig(): void
    {
        config([
            'support' => [
                'services' => [
                    [
                        'icon' => 'cloud',
                        'title' => 'admin::app.help.index.services.cloud-hosting.title',
                        'description' => 'admin::app.help.index.services.cloud-hosting.description',
                        'url' => 'https://'.Brand::DOMAIN.'/',
                        'url_label' => Brand::DOMAIN,
                    ],
                ],
                'resources' => [],
                'community' => [],
                'contact_url' => 'https://'.Brand::DOMAIN.'/',
            ],
        ]);
    }

    /**
     * Expose the approved tagline and product strings to the two surfaces that
     * are allowed to carry the tagline: the login screen and the mail chrome
     * (operator decision 11).
     *
     * Arabic is wired as approved rather than machine-translated (decision 8).
     */
    protected function publishBrandStrings(): void
    {
        config([
            /*
             * Name and colour were already resolved from any per-client
             * configuration by resolveClientBrand() (crm-xj8); these
             * fallbacks only fire if the Brand constants failed to load.
             */
            'sijilna.name' => config('sijilna.name') ?? (class_exists(Brand::class) ? Brand::NAME : 'Sijilna'),
            'sijilna.domain' => class_exists(Brand::class) ? Brand::DOMAIN : 'mohamedlabs.com',

            /*
             * The approved identity colour, so the fork's own blades carry a
             * brand fallback instead of the vendor's `#0E90D9`.
             */
            'sijilna.brand_color' => config('sijilna.brand_color') ?? (class_exists(Brand::class) ? Brand::PRIMARY_COLOR : '#0B3C5D'),
            'sijilna.tagline.en' => config('sijilna.tagline_en') ?? 'Every deal, on the record.',
            'sijilna.tagline.ar' => config('sijilna.tagline_ar') ?? 'كل فرصة لها سجل.',

            /*
             * Installer caption under the wizard logo. The English wording is
             * the operator-approved "a project by Sijilna" (decision 3); the
             * Arabic value is the approved installer string already reviewed
             * for that slot (copy-deck.md §3.5), not a new translation.
             */
            'sijilna.installer.caption_en' => 'a project by Sijilna',
            'sijilna.installer.caption_ar' => 'نظام إدارة عملاء تستضيفه بنفسك',
        ]);
    }

    /**
     * Put the brand package's views first for every namespace the app uses.
     *
     * resources/views/vendor/<hint> cannot be used: that directory is ignored
     * by git, so an override placed there can never be committed. Prepend the
     * package directories instead; anything not shipped here falls through to
     * the core view untouched.
     *
     * The namespace set comes from `Brand::OVERRIDDEN_NAMESPACES`, which
     * `tests/Feature/RebrandRegressionTest.php` reads for its scan map. A
     * hardcoded list here once omitted `web_form`, and the public web form kept
     * rendering vendor artwork that no guard could see; keep this list and the
     * test reading one constant.
     */
    protected function prependBrandViewNamespaces(string $brandPath): void
    {
        $views = $brandPath.'/resources/views';

        if (! is_dir($views)) {
            return;
        }

        if (! class_exists(Brand::class)) {
            Log::error('Sijilna branding: brand constants are missing, so no view namespace was overridden.');

            return;
        }

        foreach (array_keys(Brand::OVERRIDDEN_NAMESPACES) as $namespace) {
            $path = $views.'/'.$namespace;

            if (is_dir($path)) {
                $this->app->make('view')->prependNamespace($namespace, $path);
            }
        }

        /*
         * The public marketing pages (crm-az6) are this package's own views,
         * not overrides of a core namespace: `resources/views/` at the app
         * root is gitignored, so the blades live here under a `marketing`
         * hint of their own. No core namespace is shadowed.
         */
        if (is_dir($views.'/marketing')) {
            $this->app->make('view')->addNamespace('marketing', $views.'/marketing');
        }
    }

    /**
     * The `x-admin::*` anonymous components are overridden through the `admin`
     * VIEW NAMESPACE, not through a hash hint.
     *
     * MEASURED, and it is not what the lane brief assumed: this Laravel
     * version's ComponentTagCompiler resolves `<x-admin::layouts.header />`
     * through `admin::components.layouts.header.index`. The resolution order is
     * findClassByComponent() -> guessClassName() ->
     * guessAnonymousComponentUsingNamespaces() -> guessAnonymousComponentUsingPaths()
     * (vendor/laravel/framework/src/Illuminate/View/Compilers/ComponentTagCompiler.php),
     * and the namespaces step runs first with the default `components.` prefix
     * prepended, so `admin::layouts.header` becomes
     * `admin::components.layouts.header` and then `.index` (guessViewName()).
     * The compiled layout proves it:
     * `AnonymousComponent::resolve(['view' => 'admin::components.layouts.header.index'])`.
     *
     * Registering a file under the opaque hint that
     * Blade::anonymousComponentPath($dir, 'admin') creates therefore has NO
     * effect on a rendered page: guessAnonymousComponentUsingPaths() is never
     * reached for these tags. The working mechanism is an ordinary namespace
     * override — this package ships
     * resources/views/admin/components/layouts/header/index.blade.php and
     * prependBrandViewNamespaces() puts that directory first, so the `admin`
     * namespace finds the copy and everything unshipped falls through to core.
     */

    /**
     * Serve the approved brand marks from this package.
     *
     * Views need a URL, not a path, and the built bundles
     * (public/admin/build/**, public/installer/build/**) are build output that
     * `npm run build` overwrites, so the vendor artwork cannot be replaced by
     * editing them. This route serves the six approved SVGs out of the
     * package, which is also why no raster file has to be published for the
     * in-page marks.
     *
     * The allowlist is explicit, not a pattern: it is the list of marks the fork
     * has actually approved, and an `*.svg` glob would serve anything dropped
     * into the directory. It is read from `Brand::SERVED_ASSETS` so the route and
     * any test asserting the served set cannot drift.
     */
    protected function registerBrandAssetRoute(string $brandPath): void
    {
        $assets = $brandPath.'/resources/assets';

        $allowed = class_exists(Brand::class) ? Brand::SERVED_ASSETS : [];

        $this->app->make('router')->get('sijilna/asset/{file}', function (string $file) use ($assets, $allowed) {
            abort_unless(in_array($file, $allowed, true), 404);

            $path = $assets.'/'.$file;

            abort_unless(is_file($path), 404);

            return response()->file($path, [
                'Content-Type' => 'image/svg+xml',
                'Cache-Control' => 'max-age=10080, public',
            ]);
        })->where('file', '[A-Za-z0-9_\-\.]+')->name('sijilna.asset');
    }

    /**
     * Serve the design-token stylesheet from this package.
     *
     * The token layer (bead crm-7qu.3) has to reach every admin page, and the
     * only two ways to do that are a build step or a served file. A build step
     * would mean editing the core Vite entry (`src/Resources/assets/css/app.css`)
     * - a second core file - and it would still put the tokens in build output
     * that `npm run build` overwrites. Serving the package's own file keeps the
     * brand package self-hosted and keeps the core edit count at one.
     *
     * Served with a long cache and a `?v=<mtime>` query the two layouts append,
     * so a client's browser cannot keep an old palette across an upgrade: the
     * mtime changes when the file changes, which changes the URL.
     *
     * `config('sijilna.tokens_version')` is set here, in boot(), because the
     * layouts render it and neither of them knows the package's path.
     */
    protected function registerTokenStylesheet(string $brandPath): void
    {
        $stylesheet = $brandPath.'/resources/assets/'.self::TOKENS_STYLESHEET;
        $override = $this->tokenOverrideStylesheet();
        $version = is_file($stylesheet) ? (string) filemtime($stylesheet) : '0';

        config([
            'sijilna.tokens_version' => $override !== ''
                ? $version.'-'.substr(md5($override), 0, 8)
                : $version,
        ]);

        $this->app->make('router')->get(self::TOKENS_URI, function () use ($stylesheet) {
            abort_unless(is_file($stylesheet), 404);

            $headers = [
                'Content-Type' => 'text/css; charset=UTF-8',
                'Cache-Control' => 'max-age=604800, public',
            ];

            $override = $this->tokenOverrideStylesheet();

            if ($override === '') {
                return response()->file($stylesheet, $headers);
            }

            return response((string) file_get_contents($stylesheet)."\n".$override, 200, $headers);
        })->name('sijilna.tokens');
    }

    /**
     * Serve the per-client Twenty accent family as its own stylesheet (blueprint §G.4).
     *
     * The admin layout links this after ui.css so the shipped Twenty accent ramp stays the
     * default and a client with no override (or a refused anchor) receives an empty
     * stylesheet and therefore exactly the clone. Only the accent family is emitted; the
     * neutral ramps and tag tones are never touched.
     */
    protected function registerAccentStylesheet(): void
    {
        $override = $this->accentOverrideStylesheet();

        config([
            'sijilna.accent_version' => $override !== '' ? substr(md5($override), 0, 8) : '0',
        ]);

        $this->app->make('router')->get(self::ACCENT_URI, function () {
            $headers = [
                'Content-Type' => 'text/css; charset=UTF-8',
                'Cache-Control' => 'max-age=604800, public',
            ];

            $override = $this->accentOverrideStylesheet();

            if ($override === '') {
                return response("/* no per-client accent override */\n", 200, $headers);
            }

            return response($override, 200, $headers);
        })->name('sijilna.accent');
    }

    protected function accentOverrideStylesheet(): string
    {
        return $this->clientPrimaryScale()['accent_css'] ?? '';
    }

    protected function clientPrimaryScale(): ?array
    {
        if (! config('sijilna.brand_color_custom') || ! class_exists(PrimaryScale::class)) {
            return null;
        }

        $palette = PrimaryScale::resolve((string) config('sijilna.brand_color', ''));

        return $palette['valid'] ? $palette : null;
    }

    protected function tokenOverrideStylesheet(): string
    {
        return $this->clientPrimaryScale()['css'] ?? '';
    }

    /**
     * Serve the token reference page.
     *
     * It renders every token in both colour modes and is the seed of the design
     * system documentation bead crm-7qu.9 completes. It is behind the admin
     * session (`user`, the Bouncer middleware) because it is developer and
     * reviewer documentation inside a client's installation, not a public page.
     *
     * The view is rendered with `view()->file()` rather than through a view
     * namespace: the brand package only overrides existing namespaces, and
     * inventing a fourth namespace for one page would add a second resolution
     * path for the next reader to learn.
     */
    protected function registerTokenReferencePage(string $brandPath): void
    {
        $page = $brandPath.'/resources/views/design/tokens.blade.php';

        if (! is_file($page)) {
            return;
        }

        $this->app->make('router')->get(self::TOKENS_REFERENCE_URI, function () use ($page) {
            $html = view()->file($page, [
                'stylesheet' => route('sijilna.tokens', ['v' => config('sijilna.tokens_version', '0')]),
                'clientPalette' => $this->clientPrimaryScale(),
            ])->render();

            return response($html, 200, ['Content-Type' => 'text/html; charset=UTF-8']);
        })->middleware(['web', 'user'])->name('sijilna.tokens.reference');
    }

    /**
     * Replace the vendor logo route.
     *
     * InstallerServiceProvider registers GET cache/{filename} as `image_cache`
     * pointing at ImageCacheController, which ignores the filename and fetches
     * a vendor-hosted logo over the network. The admin
     * layout preloads url('cache/logo/bagisto.png'), which matches that route.
     *
     * This provider boots last, and RouteCollection::addToCollections indexes
     * routes by method+uri, so registering the same URI and the same route name
     * replaces the vendor handler. The response is served from this package and
     * never touches the network; the vendor controller is not referenced.
     */
    protected function replaceVendorLogoRoute(string $brandPath): void
    {
        try {
            if (Cache::has(self::VENDOR_LOGO_CACHE_KEY)) {
                Cache::forget(self::VENDOR_LOGO_CACHE_KEY);
            }
        } catch (\Throwable $e) {
            Log::warning('Sijilna branding: could not drop the cached vendor logo.', ['error' => $e->getMessage()]);
        }

        $logo = $brandPath.'/resources/assets/sijilna-mark.svg';

        $this->app->make('router')->get('cache/{filename}', [
            'as' => 'image_cache',
            'uses' => function () use ($logo) {
                if (! is_file($logo)) {
                    abort(404);
                }

                return response()->file($logo, [
                    'Content-Type' => 'image/svg+xml',
                    'Cache-Control' => 'max-age=10080, public',
                ]);
            },
        ])->where(['filename' => '[ \w\\.\\/\\-\\@\(\)\=]+']);
    }
}
