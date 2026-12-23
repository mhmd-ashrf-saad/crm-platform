<?php

/*
|--------------------------------------------------------------------------
| Per-client white-label brand (crm-xj8)
|--------------------------------------------------------------------------
|
| The raw, unvalidated brand values for THIS instance, read from the
| environment so a client instance is re-branded by provisioning alone —
| set the variables in the instance's .env (see .env.example), place the
| logo/favicon files on the `public` storage disk, and restart; no code
| edit and no rebuild per client. Nothing client-specific belongs in this
| repository: every variable below is unset in the shipped templates.
|
| `BrandingServiceProvider` resolves these through
| `Sijilna\Brand\Brand::resolveClientBrand()` at boot: an absent value
| keeps the house brand, and a present-but-invalid value (unparseable or
| low-contrast colour, missing logo file, unsafe path or name) falls back
| to the house value for that field and logs a warning. One primary
| colour is the palette anchor: `PrimaryScale` derives the full primary
| ramp from it in OKLCH, and an anchor or derived role below its
| contrast floor is refused whole, keeping the house palette.
|
| Keys without a `SIJILNA_BRAND_*` variable are null here and null in the
| resolved brand; the provider's own `sijilna.*` defaults (set at boot
| from the resolved values) are what views read.
|
| This file also carries non-brand instance settings — `force_https`, the
| `installer` defaults and the demo keys below. Those are not brand-null
| values, and the brand resolver never reads them: `force_https` and the
| installer's application name/URL and database defaults carry fallbacks,
| while `installer.locale`, `installer.currency` and the demo credentials
| path are optional nulls filled by the operator or defaulted by the
| consumer.
*/

return [

    // force_https, installer.app_name/app_url and installer.db.* carry fallbacks; installer.locale, installer.currency and demo_credentials_path are optional nulls.
    'force_https' => env('APP_FORCE_HTTPS', false),

    'installer' => [
        'app_name' => env('APP_NAME', 'Sijilna CRM'),
        'app_url' => env('APP_URL', 'http://localhost:8000'),
        'locale' => env('APP_LOCALE'),
        'currency' => env('APP_CURRENCY'),
        'db' => [
            'host' => env('DB_HOST', '127.0.0.1'),
            'port' => env('DB_PORT', '3306'),
            'database' => env('DB_DATABASE', ''),
            'prefix' => env('DB_PREFIX', ''),
            'username' => env('DB_USERNAME', ''),
        ],
    ],

    'name' => env('SIJILNA_BRAND_NAME'),
    'name_ar' => env('SIJILNA_BRAND_NAME_AR'),
    'primary_color' => env('SIJILNA_BRAND_PRIMARY_COLOR'),
    'logo_path' => env('SIJILNA_BRAND_LOGO_PATH'),
    'favicon_path' => env('SIJILNA_BRAND_FAVICON_PATH'),
    'tagline_en' => env('SIJILNA_BRAND_TAGLINE_EN'),
    'tagline_ar' => env('SIJILNA_BRAND_TAGLINE_AR'),

    /*
    |--------------------------------------------------------------------------
    | Public demo instance
    |--------------------------------------------------------------------------
    |
    | A public demo instance is a throwaway sales surface, not a client
    | installation: it holds seeded fixture data only, outbound mail is
    | disabled, and `sijilna:demo-reset` rebuilds it on a schedule. The flag
    | is deliberately opt-in and defaults off, so a client instance — which
    | never sets it — can neither schedule a reset nor run one, and the
    | demo command refuses to touch a database that was not declared a demo.
    |
    | `demo_reset_at` is the daily reset time in APP_TIMEZONE (24-hour
    | HH:MM). The scheduled reset also rotates the demo passwords, so a
    | prospect login lasts until the next reset.
    |
    */

    'demo_instance' => (bool) env('SIJILNA_DEMO_INSTANCE', false),

    'demo_reset_at' => env('SIJILNA_DEMO_RESET_AT', '03:00'),

    // Whole-path override for DemoCredentials::path(); null or empty uses the database-derived name.
    'demo_credentials_path' => env('DEMO_SEED_CREDENTIALS_PATH'),

    /*
    | Mailer names that cannot deliver a message outside this instance.
    | `log` writes the message to the log channel and `array` keeps it in
    | memory; neither opens a network connection. Anything else — smtp,
    | ses, sendmail, failover, a custom transport — can send real mail and
    | fails the demo guard in DemoResetCommand.
    */

    'demo_mailers' => ['log', 'array'],

    /*
    |--------------------------------------------------------------------------
    | Public demo URL
    |--------------------------------------------------------------------------
    |
    | The landing page links to the public demo instance only when this is
    | set (SIJILNA_DEMO_URL). It stays empty until the demo instance is
    | reachable at its own hostname (crm-6qf's operator steps), so no page
    | links to an address that does not answer yet.
    |
    | See docs/ops/landing-page.md.
    |
    */

    'demo_url' => env('SIJILNA_DEMO_URL', ''),

    /*
    |--------------------------------------------------------------------------
    | Marketing home page
    |--------------------------------------------------------------------------
    |
    | The landing page answers at "/" only where this is true
    | (SIJILNA_MARKETING_HOME=true): the product-domain instance that points
    | a prospect here. Client instances leave it false, so their root keeps
    | redirecting to the admin login as before. /offer and /contact stay
    | reachable either way.
    |
    */

    'marketing_home' => env('SIJILNA_MARKETING_HOME', false),

];
