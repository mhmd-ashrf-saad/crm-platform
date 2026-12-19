<?php

namespace Sijilna\Brand;

use Illuminate\Support\Facades\Storage;

/**
 * The locked Sijilna brand constants.
 *
 * Kept in the brand package rather than in a config file so that the provider
 * under app/Providers and the package's own artisan command read one source.
 * Nothing here names a vendor.
 */
final class Brand
{
    /**
     * Product name.
     */
    public const NAME = 'Sijilna';

    /**
     * Approved primary domain.
     */
    public const DOMAIN = 'sijilna.com';

    /**
     * Register blue, the approved identity colour (brand/palette.md).
     *
     * This is the value the admin's `--brand-color` custom property must carry.
     * Upstream's `general.settings.menu_color.brand_color` field defaults to
     * `#0E90D9` (the legacy upstream blue), and `SystemConfig::getDefaultConfig()` can only
     * reach a config key when one is set — so `#0E90D9` was what every branded
     * surface rendered until this constant existed.
     */
    public const PRIMARY_COLOR = '#0B3C5D';

    /**
     * The raster brand mark, and where it is published on the `public` disk.
     *
     * A raster, not the SVG: the generated dashboard PDF is rendered by dompdf
     * and base64-encoded by
     * `Webkul\Admin\Http\Controllers\DashboardController::getLogoDataUri()`,
     * and the Settings field that also writes this key validates
     * `mimes:bmp,jpeg,jpg,png,webp` — so the SVG lockups served by
     * `route('sijilna.asset')` are deliberately NOT what is published here.
     *
     * @see resources/assets/sijilna-wordmark-1024.png (rendered from
     *      brand/sijilna-wordmark.svg on the `#FAF7F1` paper surface)
     */
    public const LOGO_SOURCE = 'sijilna-wordmark-1024.png';

    /**
     * The published path of {@see self::LOGO_SOURCE} on the `public` disk.
     * `getLogoDataUri()` requires `Storage::disk('public')->exists($path)`.
     */
    public const PUBLISHED_LOGO_PATH = 'sijilna/sijilna-wordmark-1024.png';

    /**
     * The 16 px favicon cut, as a raster.
     */
    public const FAVICON_SOURCE = 'sijilna-favicon-48.png';

    /**
     * The published path of {@see self::FAVICON_SOURCE} on the `public` disk.
     */
    public const PUBLISHED_FAVICON_PATH = 'sijilna/sijilna-favicon-48.png';

    /**
     * The reversed wordmarks the asset route must also admit.
     *
     * The four light-mode marks below are paired with a `-reversed` cut of each
     * wordmark, and three overrides request them: the admin header logo, the
     * mobile sidebar logo and the error page logo (all in dark mode). They
     * shipped in `resources/assets/` but were missing from the route allowlist,
     * so those three surfaces rendered a 404 image in dark mode — on the exact
     * pages the rebrand exists to fix. One list, four light + two reversed.
     *
     * @var list<string>
     */
    public const SERVED_ASSETS = [
        'sijilna-mark.svg',
        'sijilna-mark-favicon.svg',
        'sijilna-wordmark.svg',
        'sijilna-wordmark-ar.svg',
        'sijilna-wordmark-reversed.svg',
        'sijilna-wordmark-ar-reversed.svg',
    ];

    /**
     * The view namespaces this brand package overrides, keyed by namespace with
     * the core view directory that namespace would otherwise resolve to.
     *
     * THIS IS THE ONE SOURCE OF TRUTH for the override set.
     * `BrandingServiceProvider::prependBrandViewNamespaces()` iterates these
     * keys to prepend the brand views directory, and
     * `tests/Feature/RebrandRegressionTest.php` builds its override-first scan
     * map from the same keys. It was a hardcoded `['admin', 'installer']` list on
     * both sides once, they drifted, and the public WebForm page kept serving
     * the vendor logo and favicon while the guard stayed green — so do not
     * reintroduce a second list anywhere.
     *
     * @var array<string, string>
     */
    public const OVERRIDDEN_NAMESPACES = [
        'admin' => 'packages/Webkul/Admin/src/Resources/views',
        'installer' => 'packages/Webkul/Installer/src/Resources/views',
        'web_form' => 'packages/Webkul/WebForm/src/Resources/views',
    ];

    /**
     * The path-only URL of a served brand asset, for a browser page.
     *
     * `route('sijilna.asset', ...)` expands against `APP_URL`, so a page
     * served from any other origin -- a second port, a tunnel, a staging
     * hostname -- pointed its wordmark and favicon at `APP_URL`'s instance
     * (crm-kpu). Dropping the scheme and host leaves a path the browser
     * resolves against the origin that served the page, which is the
     * instance the visitor is actually looking at. Email keeps the
     * absolute form on purpose: a mail client has no served origin to
     * resolve against.
     */
    public static function assetUrlPath(string $file): string
    {
        return self::urlPath(route('sijilna.asset', ['file' => $file]));
    }

    /**
     * The path-only URL of a stored brand image (a configured logo or
     * favicon), for a browser page. Same reasoning as {@see assetUrlPath()}:
     * `Storage::url()` expands against the disk URL, which is built from
     * `APP_URL`, so the path is what must reach the page.
     */
    public static function storedUrlPath(string $path): string
    {
        if (str_starts_with($path, 'data:') || str_starts_with($path, '/')) {
            return $path;
        }

        return self::urlPath(Storage::url($path));
    }

    /**
     * Strip scheme and host from a generated URL, keeping path and query.
     */
    private static function urlPath(string $url): string
    {
        $parts = parse_url($url);

        $path = '/'.ltrim((string) ($parts['path'] ?? ''), '/');

        return isset($parts['query']) ? $path.'?'.$parts['query'] : $path;
    }

    /**
     * The footer credit, in the interface language the product ships.
     *
     * Register blue rgb(11, 60, 93) is #0B3C5D from the approved palette; the
     * value is stored as rich text (the field is a TinyMCE `editor`) and passes
     * through core()->sanitizeHtml() on the way into core_config.
     *
     * The credit is a STORED setting, so it cannot follow the interface locale
     * the way `admin::app.layouts.powered-by.description` does on the login page
     * -- one stored row renders the same words in every language. The shipped
     * wording is therefore the Arabic one, which is what the login page reads
     * (`مدعوم من Sijilna.`) and what the rest of this product's Arabic-first copy
     * looks like; an English install reads `Powered by` on the login page and the
     * Arabic credit at the bottom of the same screen.
     *
     * This constant is BOTH the config default
     * (`BrandingServiceProvider::overrideFooterCredit()`) and the value
     * `php artisan sijilna:brand` seeds, so a new install never renders the
     * English wording.
     */
    public const FOOTER_CREDIT = 'مدعوم من <span style="color: rgb(11, 60, 93);"><a href="https://sijilna.com" target="_blank">Sijilna</a></span>.';

    /**
     * The English footer credit this product shipped before {@see self::FOOTER_CREDIT}
     * became the Arabic wording.
     *
     * Nothing renders it any more. It is kept because it is the only record of
     * what an untouched row in an existing installation still holds, and
     * `2026_11_05_170000_repair_stale_change_log_labels_and_footer.php` matches on
     * exactly that value (as stored, i.e. after `core()->sanitizeHtml()`) to decide
     * whether the footer row is the shipped wording or an operator's own edit. A row
     * that no longer carries it is an edit and is never rewritten.
     */
    public const FOOTER_CREDIT_EN = 'Powered by <span style="color: rgb(11, 60, 93);"><a href="https://sijilna.com" target="_blank">Sijilna</a></span>.';

    /**
     * The cream paper surface the primary colour is read as text on.
     * A client primary must reach {@see self::MIN_BRAND_CONTRAST} against it
     * (and therefore against white text placed on the colour itself),
     * because `--brand-color` carries text on the paper surfaces in light
     * mode and carries paper-coloured labels on filled controls. Dark mode
     * uses the same token as an accent on dark surfaces, never as body text
     * on them, so no dark-surface floor is imposed: the house navy itself
     * would fail one and is the approved dark-mode accent.
     */
    public const PAPER_COLOR = '#FAF7F1';

    /**
     * WCAG contrast floor for a client-supplied primary colour.
     */
    public const MIN_BRAND_CONTRAST = 4.5;

    /**
     * Resolve the raw per-client brand values from instance configuration
     * (`config/sijilna.php`, fed by `SIJILNA_BRAND_*` environment variables)
     * into the values this instance renders, failing safe per field.
     *
     * crm-xj8: a client instance is re-branded by configuration alone —
     * product name (and its Arabic form), one primary colour, logo and
     * favicon paths on the `public` disk, and taglines — with no code edit
     * and no client branch anywhere. There is deliberately NO derivation:
     * a client supplies one complete primary colour or none; deriving a
     * scale from a single hue was rejected because a derived shade can put
     * unreadable text on the client's own colour, and the admin surfaces
     * consume the single `--brand-color` token.
     *
     * Fail-safe, per field and never partial: an absent value keeps the
     * house default silently; a present-but-invalid value (an unparseable
     * colour, contrast below {@see self::MIN_BRAND_CONTRAST} against the
     * paper, a name or tagline carrying markup or control characters, a
     * logo path outside the `public` disk or naming a file that is not
     * there) falls back to the house value for that field only and adds a
     * warning naming the field and reason. Half-branded output is
     * impossible by construction: every returned field is either the
     * validated client value or the complete house value.
     *
     * @param  array<string, mixed>  $raw  raw values keyed `name`, `name_ar`,
     *                                     `primary_color`, `logo_path`,
     *                                     `favicon_path`, `tagline_en`, `tagline_ar`
     * @param  callable(string): bool  $pathExists  whether a `public`-disk path exists
     * @return array{name: ?string, name_ar: ?string, primary_color: string, primary_color_custom: bool, logo_path: string, logo_custom: bool, favicon_path: string, favicon_custom: bool, tagline_en: ?string, tagline_ar: ?string, warnings: list<string>}
     */
    public static function resolveClientBrand(array $raw, callable $pathExists): array
    {
        $warnings = [];

        $name = self::resolveDisplayString($raw['name'] ?? null, 'name', 80, $warnings);
        $nameAr = self::resolveDisplayString($raw['name_ar'] ?? null, 'name_ar', 80, $warnings);

        $primaryColor = self::PRIMARY_COLOR;
        $primaryColorCustom = false;
        $candidateColor = $raw['primary_color'] ?? null;

        if (is_string($candidateColor) && trim($candidateColor) !== '') {
            $normalized = self::normalizeHexColor($candidateColor);

            if ($normalized === null) {
                $warnings[] = 'primary_color is not a #RGB or #RRGGBB colour; keeping the house colour.';
            } elseif (self::contrastRatio($normalized, self::PAPER_COLOR) < self::MIN_BRAND_CONTRAST) {
                $warnings[] = 'primary_color contrast against the paper surface is below '.self::MIN_BRAND_CONTRAST.'; keeping the house colour.';
            } else {
                $primaryColor = $normalized;
                $primaryColorCustom = true;
            }
        }

        [$logoPath, $logoCustom] = self::resolveAssetPath($raw['logo_path'] ?? null, self::PUBLISHED_LOGO_PATH, 'logo_path', $pathExists, $warnings);
        [$faviconPath, $faviconCustom] = self::resolveAssetPath($raw['favicon_path'] ?? null, self::PUBLISHED_FAVICON_PATH, 'favicon_path', $pathExists, $warnings);

        return [
            'name' => $name,
            'name_ar' => $nameAr,
            'primary_color' => $primaryColor,
            'primary_color_custom' => $primaryColorCustom,
            'logo_path' => $logoPath,
            'logo_custom' => $logoCustom,
            'favicon_path' => $faviconPath,
            'favicon_custom' => $faviconCustom,
            'tagline_en' => self::resolveDisplayString($raw['tagline_en'] ?? null, 'tagline_en', 120, $warnings),
            'tagline_ar' => self::resolveDisplayString($raw['tagline_ar'] ?? null, 'tagline_ar', 120, $warnings),
            'warnings' => $warnings,
        ];
    }

    /**
     * Normalize `#RGB`/`#RRGGBB` (any case) to uppercase `#RRGGBB`; null when
     * the value is not exactly one of those two shapes.
     */
    public static function normalizeHexColor(string $value): ?string
    {
        $value = trim($value);

        if (preg_match('/^#([0-9a-fA-F]{3})$/', $value, $matches) === 1) {
            $short = $matches[1];

            $value = '#'.$short[0].$short[0].$short[1].$short[1].$short[2].$short[2];
        }

        return preg_match('/^#[0-9a-fA-F]{6}$/', $value) === 1 ? strtoupper($value) : null;
    }

    /**
     * WCAG contrast ratio between two `#RRGGBB` colours, in [1, 21].
     */
    public static function contrastRatio(string $hexA, string $hexB): float
    {
        $luminance = function (string $hex): float {
            $channels = [
                hexdec(substr($hex, 1, 2)) / 255,
                hexdec(substr($hex, 3, 2)) / 255,
                hexdec(substr($hex, 5, 2)) / 255,
            ];

            $linear = array_map(
                fn (float $channel): float => $channel <= 0.03928 ? $channel / 12.92 : (($channel + 0.055) / 1.055) ** 2.4,
                $channels,
            );

            return 0.2126 * $linear[0] + 0.7152 * $linear[1] + 0.0722 * $linear[2];
        };

        $light = max($luminance($hexA), $luminance($hexB));
        $dark = min($luminance($hexA), $luminance($hexB));

        return ($light + 0.05) / ($dark + 0.05);
    }

    /**
     * A present display string (product name or tagline) is accepted only as
     * trimmed, markup-free, control-free text within its length; an absent
     * or blank value is null with no warning, a rejected one is null with a
     * warning.
     *
     * @param  list<string>  $warnings
     */
    protected static function resolveDisplayString(mixed $value, string $field, int $maxLength, array &$warnings): ?string
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        $value = trim($value);

        if (mb_strlen($value) > $maxLength || preg_match('/[<>&\x00-\x1F\x7F]/', $value) === 1) {
            $warnings[] = $field.' must be at most '.$maxLength.' characters with no markup or control characters; keeping the house value.';

            return null;
        }

        return $value;
    }

    /**
     * A client logo/favicon is a path relative to the `public` disk naming
     * an existing raster (the formats the Settings logo field accepts:
     * bmp, jpeg, jpg, png, webp). Traversal, absolute paths and missing
     * files fall back to the house path with a warning.
     *
     * @param  callable(string): bool  $pathExists
     * @param  list<string>  $warnings
     * @return array{0: string, 1: bool}
     */
    protected static function resolveAssetPath(mixed $value, string $fallback, string $field, callable $pathExists, array &$warnings): array
    {
        if (! is_string($value) || trim($value) === '') {
            return [$fallback, false];
        }

        $value = trim($value);
        $segments = explode('/', $value);

        $wellFormed = ! str_starts_with($value, '/')
            && ! str_contains($value, '\\')
            && ! str_contains($value, "\0")
            && ! in_array('..', $segments, true)
            && ! in_array('.', $segments, true)
            && preg_match('/\.(bmp|jpe?g|png|webp)$/i', $value) === 1;

        if (! $wellFormed) {
            $warnings[] = $field.' must be a raster path relative to the public disk, with no traversal; keeping the house file.';

            return [$fallback, false];
        }

        if (! $pathExists($value)) {
            $warnings[] = $field.' names a file that is not on the public disk; keeping the house file.';

            return [$fallback, false];
        }

        return [$value, true];
    }
}
