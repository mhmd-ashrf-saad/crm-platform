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
| colour is the whole palette surface — there is no derivation.
|
| Keys without a `SIJILNA_BRAND_*` variable are null here and null in the
| resolved brand; the provider's own `sijilna.*` defaults (set at boot
| from the resolved values) are what views read.
*/

return [
    'name' => env('SIJILNA_BRAND_NAME'),
    'name_ar' => env('SIJILNA_BRAND_NAME_AR'),
    'primary_color' => env('SIJILNA_BRAND_PRIMARY_COLOR'),
    'logo_path' => env('SIJILNA_BRAND_LOGO_PATH'),
    'favicon_path' => env('SIJILNA_BRAND_FAVICON_PATH'),
    'tagline_en' => env('SIJILNA_BRAND_TAGLINE_EN'),
    'tagline_ar' => env('SIJILNA_BRAND_TAGLINE_AR'),
];
