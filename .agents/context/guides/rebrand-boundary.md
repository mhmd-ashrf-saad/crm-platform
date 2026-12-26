<!-- Context: guides/rebrand-boundary.md | Priority: high | Version: 2.2 | Updated: 2026-12-23 -->

# Rebrand Boundary

Where the fork's rebranding stops. The operator decided this on 2026-10-16; do not
widen it because an internal identifier looks like an oversight — it is not.

**The decision:** every Webkul PHP namespace, every `packages/Webkul/**` path and
every composer package name stays exactly as it is. None of them is in scope.

## Why internals stay

- They are not a client-visible surface. A rename buys nothing a user can see.
- The scale is not small: `git grep -i webkul` matches 611 tracked files and
  about 1,770 lines at the time of writing, ~560 files of them under `packages/`.
- Renaming ~560 files is the later operator decision `crm-rvj.3`. The
  `upstream` remote was retired on 2026-12-19, so no merge blocks a rename —
  only its cost and churn do. See
  [../operations/environment-and-deployment.md](../operations/environment-and-deployment.md)
  for the branch model.
- Branding is presentation. It reaches users through override and configuration
  surfaces, not through namespaces.

## In scope and out of scope

The operator's decided scope, in substance:

### In scope

- User-facing surfaces: login, admin header/footer, page titles, dashboard text,
  generated PDFs, transactional email templates and signatures, installer
  banner, error pages, favicon.
- Repo identity: README, `composer.json` package name, GitHub description and
  topics, `.env.example` comments.

### Out of scope

- PHP namespaces, `packages/Webkul/**` paths.
- Composer package and dependency names.
- Upstream issue templates and upstream CI workflows.
- `config/sijilna-vite.php`, unless an override path exists.
- The `vendor/` tree.

## The boundary

Branding goes through an override or configuration surface — a whole-file view
under `packages/Sijilna/Brand/resources/views/**` prepended by
`BrandingServiceProvider`'s view namespace. That is a preference now, not a
prohibition: never-modify-core was retired on 2026-11-01 and the `upstream`
remote on 2026-12-19, so no upstream merge constrains design — `AGENTS.md`
records both.

## Recorded core edits

Every core upstream file this tree changes on purpose is listed here; merge debt is no longer a reason to refuse one, recording it still is. New entries arrive as `changes/<bead>.core.md` fragments, which `make changes` folds into this table.

| File | Change | Why it could not be an override |
| ---- | ------ | ------------------------------- |
| `packages/Webkul/Admin/tailwind.config.js` | The Sijilna token map: every Tailwind palette family the admin views use is redefined between `tokens:palette` markers from `packages/Sijilna/Brand/tokens/sijilna-tokens.json` (`make tokens`) to read the `--sijilna-*` channels in `packages/Sijilna/Brand/resources/assets/css/sijilna-tokens.css`, and `content` scans the Brand package views; the full table is in [palette-token-map.md](palette-token-map.md). `crm-rvj.4` reworded two comments that still named the upstream vendor (no code, value or mapping changed) | Tailwind resolves the Admin palette and content globs from this config, and a Brand package cannot override them. |
| `packages/Webkul/WebForm/tailwind.config.js` | Added the generated `tokens:palette` map between markers from the same token source (crm-e2sj.4 / crm-hq70), so the public form package resolves the same palette families | Tailwind resolves the WebForm palette from this config, not from the Brand package. |
| `packages/Webkul/Installer/tailwind.config.js` | Added the generated `tokens:palette` map between markers from the same token source (crm-e2sj.4 / crm-hq70), so the installer package resolves the same palette families | Tailwind resolves the Installer palette from this config, not from the Brand package. |
| `bootstrap/providers.php` | Two lines: a `use App\Providers\BrandingServiceProvider;` import and one entry at the end of the returned array | The provider must be registered, and a package that is not a composer package cannot auto-register. The brand *resources* live in `packages/Sijilna/Brand`, but the class sits in `app/Providers/`, which the existing `App\` PSR-4 entry already autoloads — so no `composer.json` autoload change and no lock churn were needed. |
| `packages/Webkul/{Admin,Installer}/src/Resources/lang/{es,fa,ja,ko,pt_BR,tr,vi,zh_CN}/app.php` — 16 files | **Values, not deletions**: the 8 Admin and 15 Installer vendor-branded keys per locale return at their original positions carrying that locale's own pre-rebrand translation, vendor token replaced by the brand. Measured 2026-10-17: `git diff --numstat bf545355` = 7/7 per Admin file and 14/14 per Installer file (15/15 in `ko`, `tr`), 170 changed lines | See *Why the locale values are edited in place* below. |
| `packages/Webkul/{Admin,Installer}/src/Resources/lang/{en,ar}/app.php` — 4 files | Value rewrites, not deletions: 8 keys per Admin locale and 14 per Installer locale, plus the installer caption's `sijilna-info`; measured 2026-10-17 against `bf545355` as 8/8 and 15/15 in `en` and in `ar` | `FileLoader::loadNamespaceOverrides()` reads an override only from `lang/vendor/{namespace}/{locale}/app.php`, and `/lang/vendor` is gitignored (`.gitignore:26`), so no override file can be committed — the same constraint as the value edits above. |
| `README.md` | Rewritten — 186 insertions / 119 deletions; 219 lines now, 152 at `HEAD` | Not a loadable surface. |
| `composer.json` | `name` and `description` only | Project identity; nothing loads it as a surface, and it is what moved `composer.lock`'s `content-hash`. |
| `.env.example` | `APP_NAME`, `MAIL_FROM_ADDRESS`, `MAIL_DOMAIN` values (3 lines) | A documented template, never loaded at runtime. |
| `tests/Feature/HelpTest.php` | Deleted, replaced by `tests/Feature/RebrandRegressionTest.php` | The upstream test asserted the vendor help content that the rebrand removes. |
| `composer.lock` | One line, `content-hash` (`92387f91…` → `6133d5a2…`) | Must be regenerated with Composer's own algorithm if any hashed key in `composer.json` changes again; `composer update --lock` cannot resolve offline here. |
| `packages/Webkul/Automation/src/Helpers/Entity/Activity.php` | One line, 318: the iCal `PRODID`, the vendor's own value → `PRODID:-//Sijilna//Sijilna//EN` | The string is hardcoded in a helper with no config key, view or lang surface, and calendar clients render it. |
| `tests/Feature/Security/HtmlSanitizationTest.php` | The sanitisation fixture's URL and text swapped to the brand domain (the vendor domain and wordmark → `mohamedlabs.com`/`Sijilna`) | A test fixture has no view or config surface to override; the file sits at a `packages/Webkul` path kept as it is. |
| `packages/Webkul/Admin/src/Config/core_config.php` | Operator request 2026-12-20: the `general.settings.footer.label` default loses the linked website hyperlink and becomes plain `Powered by Sijilna.`; `Sijilna\Brand\Brand::FOOTER_CREDIT` and the `BrandingServiceProvider` fallback carry the Arabic plain wording, and `2026_12_20_000000_drop_website_link_from_footer_credit` rewrites an existing stored shipped row | The default is a field entry in the core config array, read by `SystemConfig::getDefaultConfig()` when no `settings.footer.label` override or `core_config` row is present; no view or provider surface can change that fallback text. |
| `packages/Webkul/Admin/src/Config/support.php` | Operator direction 2026-12-23: the two surviving support destinations use the owned root `https://mohamedlabs.com/` and `mohamedlabs.com` instead of the retired unowned domain; the provider override derives them from `Brand::DOMAIN` | The core config file is what flows back into `config('support')` if the provider override is removed; its values must match the owned identity too. |
| `packages/Webkul/Installer/src/Events/ComposerEvents.php` | Operator direction 2026-12-23: the console promo box links the owned root `https://mohamedlabs.com/` instead of the retired unowned domain | The promo line is hardcoded console output with no config or view surface; accepted residual 1 below still covers its wording. |
| `AGENTS.md` | Fork identity in the header (3 lines) plus a 17-line "Rebrand boundary" subsection, on a file the fork had already expanded from upstream's 70 lines to 274 at `HEAD` (+204 lines, commit `b9d80f3a`); 297 lines in the working tree | Agent instructions are read directly; nothing loads them as an overridable surface. A merge collides on the whole fork project section, rebrand or not. |
| `packages/Webkul/Admin/src/Resources/views/quotes/pdf.blade.php` | The header now prints the brand wordmark — `packages/Sijilna/Brand/resources/assets/sijilna-wordmark-ar.svg` for a right-to-left document, `sijilna-wordmark.svg` otherwise, chosen the way the login, mail and error blades choose theirs — resolved with `base_path()` and guarded by `is_file()`, in normal flow above the title; and the line-item table states every column's width while its six figure columns give up 12px of horizontal padding each, so the product-name column holds ~173pt of content instead of ~26pt. `crm-892`; carries the commit that adds this row. The percentage widths that row introduced were reworked to absolute mm widths summing inside the 577pt table (figure columns at their measured token minima, the name column widest at 54mm) after `crm-7d9` measured mPDF shrinking the percentage columns until discount digits broke mid-number beside a twice-demo-length name | The brand *mark* is reached from core code here rather than from an override because the fix is not only the mark: the same view's line-item table was over-constrained, and a whole-file copy of a 700-line PDF template to add a logo would fork a document that upstream owns in full — the copy would then miss upstream's own changes to it. The asset is read as a local `base_path()` path, never the `sijilna.asset` route, because dompdf fetches no remote URLs and mPDF would issue an HTTP request into the application it renders inside. |
| `packages/Webkul/DataGrid/src/DataGrid.php`, `packages/Webkul/Admin/src/Config/acl.php`, six `packages/Webkul/Admin/src/DataGrids/**` grids and `packages/Webkul/User/src/DataPatches/GrantExportPermissionsToCustomRolesPatch.php` (run through `sijilna:data-patches`; migration `2026_11_29_000000_grant_export_permissions_to_custom_roles` was emptied by `crm-tzen.1.1`) | A security fix (`crm-hb1`), not branding: `DataGrid` gains `getExportPermissionKey()` (null by default) and refuses `processExportRequest()` with a 401 when the declared key is missing; `acl.php` gains six `*.export` keys whose route names sit outside the `admin.*` tree; the six client-data grids declare their key; the data patch grants each new key to custom roles already holding that module's view key | Export has no route of its own — it is a query flag on the grid's index route, dispatched inside the shared base class — so there is no route, middleware or view to override, and a `custom` role's permission list is database data no override reaches. |

| `packages/Webkul/Installer/src/Helpers/DatabaseManager.php` and `packages/Webkul/Installer/src/Console/Commands/Installer.php` (the data half of `destructiveTargetProblem()` now delegating) | `crm-rkf`: the web installer's `migrate:fresh` is fenced on the data it would destroy — `installation.completed` or administrator rows — before the call, and answers a readable 409 instead of wiping; the CLI's own data fence moved onto `DatabaseManager` so one copy serves both paths. `crm-7ov` edited the same command unrecorded; this row covers both files | The destructive call and both of its callers are core classes. `InstallerController` reaches `migration()` through the container binding, and a view or config surface cannot wrap a `migrate:fresh` that the class performs on itself; the fence has to sit on the call site or it is decoration. |
| `packages/Webkul/Core/src/Traits/Sanitizer.php` | `sanitizeSvg()` now drops an upload the sanitizer rejects instead of storing a regex-scrubbed copy of it, with the sanitizer's `getXmlIssues()` logged through `logger()->warning()`; the exception path logs the throwable through `logger()->error()` instead of its message string. Forced by `enshrined/svg-sanitize` 1.1.1, which returns `false` for input it will not vouch for (DTD entity, non-SVG root, `<use>` bomb) where 0.22.0 returned half-cleaned markup. `crm-1ra` | The trait **is** the integration point — `sanitizeSvg()` is the whole vendor-call wrapper, and four call sites (`TinyMCEController`, `AttributeValueRepository`, `Core`, `CoreConfigRepository`) inherit it, so there is no seam to override: a replacement would have to be pulled in by editing all four callers. |

| `packages/Webkul/Admin/src/Resources/views/components/layouts/anonymous.blade.php`, `packages/Webkul/WebForm/src/Resources/views/components/layouts/index.blade.php`, the three core `sessions/*.blade.php` views, and their `packages/Sijilna/Brand/` overrides | `crm-ei8`: both layouts server-render the `dark` class on `<html>` from the `dark_mode` cookie (the authenticated admin layout already did) and carry `dark:bg-gray-950` on `<body>`, so the `dark:` utilities the session, error and web-form views already shipped stop being dormant; the session views also pick the dark logo mark under the cookie and dim the powered-by line in dark | Each layout and session view exists twice — core and Brand override, the override replacing the core file wholesale — so a one-sided edit would never render (the Brand copies are the ones served); the core copies are edited in the same change so removing an override cannot silently lose dark mode. The anonymous surfaces have no config or provider seam that could inject the class: it is rendered in the layout's `<html>` tag, exactly where the admin layout renders it. |
| `packages/Webkul/Admin/src/Resources/assets/css/app.css` | `crm-7qu.14`: five leftovers the token layer could not reach from outside the file - the `p { @apply text-[14px] !leading-[17px] }` rule (its `!important` beat every A.5 role line-height and the 16 px / 28 px Arabic body floor, so it is now the A.5 body role in both columns and carries no `!important`); `html.dark [class^="icon-"] { color:#d1d5db }` (an attribute selector that outranked a colour utility on the icon itself, which turned the cream glyphs on the navy header grey in dark - the colour is `inherit` now); the `.shimmer` / `.light-shimmer-bg` literal `#f6f6f6` / `#f0f0f0` / `#fafafa` / `#f5f5f5` / `#1f2937` / `#1a2232` stops (now `--sijilna-surface-sunken`, `--sijilna-surface-card` and `--sijilna-border-subtle`); the `::-webkit-scrollbar`, `*` scrollbar and `.journal-scroll` literals `#f1f1f1` / `#888` / `#555` / `#fff` / `#e9e9e9` (now the surface, border-strong and border-input tokens); and the two `.dark\:bg-gray-400` / `.dark\:bg-gray-800` hex overrides (`#1f2937`, `#111827`, `#e5e7eb`, `rgb(16 24 39)` -> the neutral ramp's channel tokens) | The brand package serves the token stylesheet as a link BEFORE the Vite bundle, so nothing it declares can win a tie against the compiled output on source order. These five are declarations INSIDE core's own `@layer components` block whose selector is an element (`p`), a class-plus-attribute (`html.dark [class^="icon-"]`) or a pseudo-element (`::-webkit-scrollbar`) - there is no class of ours to out-specify, and a `!important` of our own would have to beat one of core's, which is a fight and not a fix. The rules sit where the declaration sits and every value now reads a token. Nothing else in the slice needed a core edit: the datagrid, forms, empty state, buttons, badges, the shadow scale and the arbitrary `shadow-[...]` hexes are all reached from `packages/Sijilna/Brand/resources/assets/css/sijilna-tokens.css`. |
| `packages/Webkul/Admin/src/Resources/assets/css/app.css` | `crm-7qu.16`: the Arabic RTL pass on the core stylesheet. The sidebar corner clip and the stage chevron now write their direction as logical properties (`inset-inline-end`, `border-inline-end` / `border-inline-start` / `border-block-start`, `border-end-start-radius` / `border-end-end-radius`); the RTL chevron keeps its `::before` pseudo because the stage Vue classes paint the reached-stage fill by name (`ltr:after:bg-*` / `rtl:before:bg-*`), a `.dark[dir="rtl"] .stage::before` colour rule was added so dark Arabic draws the dark cut-out instead of the light one, and `.custom-select` keeps `background-position-x` (CSS has no logical background-position) with its RTL override reading `10px`. Measured 7 physical direction declarations -> 0 and 5 logical -> 15. The border colours `#f3f4f6` / `#030712` stay literals because the token ramp's neutral-100/950 are different hexes (`#F1EDE6` / `#031526`) and swapping them would move LTR pixels | These declarations sit inside core's own `@layer components` under pseudo-element selectors (`.stage::after`, `.sidebar-rounded::after`) and one attribute selector (`[dir="rtl"] .custom-select`); the two `.sidebar-rounded` rules also need their `[dir=ltr]` / `[dir=rtl]` specificity to outrank the `after:-right-[30px]` utility on the same nav, and the token stylesheet is served before the Vite bundle so it cannot win a tie there. The RTL MIRROR block that then patched the core views' physical utilities was deleted in crm-e2sj.2 (below): the views now carry logical direction utilities and a lint forbids physical ones. |
| `packages/Webkul/Admin/src/Resources/views/components/layouts/index.blade.php` and its Brand override | One `<meta name="app-timezone">` beside the existing `currency` meta, publishing `config('app.timezone')` so a client-side date can be built in the zone the server rendered it in | Not branding: the admin date-range e2e spec has to read the app's own clock from the page, and a page-wide fact belongs in the layout. The meta is written into both copies because the Brand override replaces this file wholesale — a core-only edit would never render. |
| `packages/Webkul/Admin/src/Http/Controllers/User/SessionController.php` | `crm-2v0t.1.1`: `store()` now returns `response()->view("admin::sessions.login", [], 401)` with the error flash on failed credentials instead of a 302 redirect back, and its return type is `RedirectResponse|Response` | The slice-1 gate (blueprint §D.4) requires HTTP 401 on a wrong password. The failed-attempt branch is in the core controller; a view or config seam cannot change the response status of `auth()->attempt()` failing, and the login view plus flash toast already render there. Only `store()`, its import and the return type changed. |
| `packages/Webkul/Admin/src/Resources/views/components/layouts/header/index.blade.php`, `.../header/desktop/mega-search.blade.php`, `.../header/mobile/mega-search.blade.php` and the six `packages/Webkul/Admin/src/Resources/views/components/shimmer/header/mega-search/*.blade.php` partials | `crm-2v0t.8.1` (slice 1b): the two mega-search views are now `<x-sijilna-ui::island>` shells rendering the CommandMenu island / mobile trigger with `NavigationConfig::commandMenu()`, the six shimmer partials are token-only skeleton rows, and the header include comments name the island | Blueprint §A and §B.7 prescribe rewriting the core view in place while keeping the route names, view names, includes and `admin.search.*` AJAX payloads; the header is the shared core include tree, so a Brand override could not replace the partials without forking that tree for every old screen. |

| `packages/Webkul/Admin/src/Resources/views/emails/layout.blade.php` and its Brand override (`packages/Sijilna/Brand/resources/views/admin/emails/layout.blade.php`) | `crm-zt2`: both mail layouts now open with `lang="{{ app()->getLocale() }}"` and `dir="{{ in_array(app()->getLocale(), ['fa', 'ar']) ? 'rtl' : 'ltr' }}"` — the same expression the Brand admin layouts use — so Arabic and Persian mail (account created, password reset, and stored workflow-email bodies rendered through `emails.common.index`) renders right-to-left instead of inheriting the bare `<html xmlns="http://www.w3.org/1999/xhtml">` with no direction. The Brand override already switched the wordmark by locale; it lacked only the direction. | The direction is a property of the mail document itself, not branding, and the fallback core layout must carry it too: the Brand override replaces this file wholesale when the Brand package loads, so a Brand-only edit would leave the core fallback rendering LTR chrome. Both copies are edited so neither path can regress. |
| `packages/Webkul/Admin/src/Resources/views/components/layouts/index.blade.php` and its Brand override, `components/modal/index.blade.php`, `components/drawer/index.blade.php`, `components/datagrid/{table,column-settings,toolbar/pagination}.blade.php`, `components/form/control-group/controls/inline/{email,phone}.blade.php` and the nine Admin lang files | `crm-uk0` keyboard pass, not branding: skip link + `<main id="main-content">` + `:focus-visible` ring in both layout copies; dialog trap/Escape/focus-return in modal and drawer; keyboard-operable sortable headers, row actions, sr-only peer checkboxes, pagination/column-settings controls and inline edit/delete icons; nine `admin::app.common.*` labels in every locale | The layout is replaced wholesale by the Brand override, so the layout edit is written into both copies or it never renders. The modal, drawer, datagrid and inline controls are the shared components every admin surface renders — a page-level override cannot reach them, and forking whole-file copies of the modal/datagrid would miss upstream's own changes to screens the keyboard pass does not touch. |

| `packages/Webkul/WebForm/src/Http/Controllers/WebFormController.php`, new `packages/Webkul/WebForm/src/Services/LeadCaptureService.php`, `packages/Webkul/WebForm/src/Routes/routes.php`, `packages/Webkul/WebForm/src/Providers/WebFormServiceProvider.php`, `packages/Webkul/WebForm/src/Models/WebForm.php`, the `2026_12_13_213529` web_forms migration, `packages/Webkul/Attribute/src/Repositories/AttributeRepository.php` (restricted codes), `packages/Webkul/Admin/src/Http/Controllers/Settings/WebFormController.php` + create/edit blades + `webforms.{create,edit}.{source,owner}` in all nine Admin locales, and both preview blades (core and the `packages/Sijilna/Brand/` override) | `crm-5t4` slice A: a named `web-form-submit` rate limiter (10/min/IP+form) on the public POST, a hidden honeypot input in both preview copies that silently drops bot-filled submissions with the normal success shape, `user_id`/`lead_source_id` columns on `web_forms` with admin Source/Owner selects so a submission lands on the form's own source and owner (lead and new person), the seeded-source fallback matched across every installer locale instead of the literal English name, and the capture logic extracted to `LeadCaptureService` with the controller delegating | The submission logic, route, limiter registration, schema and admin CRUD are core code with no override surface; the preview blade exists twice and the Brand copy replaces the core one wholesale, so the honeypot had to land in both or it would never render. |
| `packages/Webkul/Admin/src/Http/Controllers/Settings/WhatsAppController.php`, new `packages/Webkul/Admin/src/Resources/views/settings/whatsapp/index.blade.php`, the WhatsApp group in `packages/Webkul/Admin/src/Routes/Admin/settings-routes.php`, `settings.whatsapp` in `routes/breadcrumbs.php`, and `whatsapp`/`whatsapp-info` plus `settings.whatsapp.*` in all nine `packages/Webkul/Admin/src/Resources/lang/<locale>/app.php` files | `crm-2vi.3` slice 3: a read-only Settings → WhatsApp status screen showing `WHATSAPP_*` variable names with configured booleans only (the new `Webkul\WhatsApp\Services\WhatsAppSettingsStatus` never returns a value); menu and ACL keys are registered from the WhatsApp package's own `Config/menu.php`/`acl.php`, following the Google Contacts precedent | The route has to sit inside the admin settings group so the Bouncer and the `user` guard apply, and the view and its strings are Admin surfaces: the WhatsApp package is view-less by design, so per the localization rule its settings strings live in Admin rather than in a new package lang namespace. No Brand override is involved. |
| `packages/Webkul/Admin/src/Resources/views/quotes/{index,create,edit}.blade.php` and `packages/Webkul/Admin/src/Resources/views/leads/view/quotes.blade.php` | `crm-2v0t.4` (slice 6): the four quote views are rewritten in place as Ui kit screens — plain Blade page headers and existing `x-admin::attributes` form controls plus the `quote-lead`, `quote-builder` and `lead-quotes` islands, with the legacy `v-lead-quotes` inline template retired (recorded in `docs/design/twenty-hook-exceptions.md`) | Blueprint §F.4 rewrites rebuilt screens in place keeping view names, routes, controllers and AJAX payloads; a Brand override would fork the shared datagrid/attribute include tree for every old screen, so the rebuilt views stay at their existing names. |


| `packages/Webkul/Admin/src/Resources/views/components/layouts/tabs.blade.php` and `packages/Webkul/Admin/src/Resources/views/components/layouts/sidebar/mobile/index.blade.php` | `crm-2v0t.10.2`: the shell aria labels now read `admin::app.components.layouts.ui.*` (the namespace slice 1 added the keys in, across all ten locales) instead of `admin::app.layouts.ui.*`, which resolved to the literal key in the rendered shell (top-bar navigation, mobile open/close navigation, theme and profile buttons) | The keys live under `components.layouts.ui` in the Admin lang files and these core views are the shared shell includes the Brand layout renders; a translation namespace cannot be renamed from a view or config seam. |
| `packages/Webkul/Admin/src/Resources/views/**` — 55 Blade views | `crm-e2sj.2` logical-direction pass: every physical direction utility (`pl`/`pr`, `ml`/`mr`, `left`/`right`, `text-left`/`text-right`, `border-l`/`border-r`, `rounded-l`/`rounded-r`, `float-right`, `space-x-1`) migrated to Tailwind's logical utilities (`ps`/`pe`, `ms`/`me`, `start`/`end`, `text-start`/`text-end`, `border-s`/`border-e`, `rounded-s`/`rounded-e`, `float-end`, `gap-1`), existing `ltr:`/`rtl:` pairs collapsed where the logical utility makes them redundant, the drawer/modal close reserve `pr-10`/`right-2` moved to `pe-10`/`end-2`, and the tree toggle pairs `rtl:icon-left-arrow`. The hand-written 48-rule RTL MIRROR block in `packages/Sijilna/Brand/tokens/components.css` and its generated copy are deleted; `tests/Feature/RtlMirrorStylesheetTest.php` now forbids physical direction utilities in views with a documented allowlist (`left-1/2` centres, `translate-x` endpoints, the drawer's physical `right-0` pin, both-edge identity pins) | Direction belongs in the markup where the utilities are used: the brand-served CSS mirror needed a new rule per component and per class combination and still produced eight RTL review findings; wrapping a whole core view in a Brand override would fork 55 views the rebuild is still editing, and the migration changes only direction utilities, not layout or values. |
| `packages/Webkul/Lead/src/Models/Lead.php` | `crm-llw0`: `getRottenDaysAttribute()` now diffs the threshold date and today from `startOfDay()` before the non-negative integer cast `crm-az6.1` added, so the threshold and today align to calendar days and agree with the datagrid's `DATEDIFF` rotten filter | The accessor is the model attribute every lead surface reads (the kanban `LeadResource` payload and the record view header), so a view, config or provider seam cannot reach it: an override would mean replacing the Lead model. |
| `packages/Webkul/Admin/src/Resources/views/components/flat-picker/date-range.blade.php` | `crm-kjzm`: after building the inline flatpickr instance, the component jumps to the end date so the calendar opens on the month holding today instead of the start of the default range | The picker config and its inline range component live in this Blade's module script; the dashboard view cannot configure the calendar's initial month from outside. |
| `packages/Webkul/Admin/src/Bouncer.php` | Adds `constrain($query, $column, ?User $user = null)` as the single null/empty/ids authorization-scope entry and accepts a callback for predicates over more than one column | No view or config seam can add a method to the core Bouncer or change what every core repository, query and controller calls |
| `packages/Webkul/Admin/src/Queries/{Reporting/ProductReportingQuery,Reporting/PersonReportingQuery,DataGrid/UserQuery,DataGrid/TagQuery,DataGrid/RoleQuery,DataGrid/QuoteQuery,DataGrid/PersonQuery,DataGrid/OrganizationQuery,DataGrid/ActivityQuery}.php`, `packages/Webkul/Admin/src/DataGrids/Lead/LeadDataGrid.php`, `packages/Webkul/Activity/src/Queries/CalendarActivityQuery.php`, `packages/Webkul/Attribute/src/Repositories/AttributeRepository.php`, `packages/Webkul/Lead/src/Repositories/LeadRepository.php` and `packages/Webkul/Admin/src/Support/LeadKanbanBoard.php` | Each scope branch now calls `bouncer()->constrain()` with its existing columns and grouping; RoleQuery keeps the user's own role visible, PersonQuery keeps its export-only custom attributes and the OR predicates keep both columns | The scope constraint sits inside core query, repository and datagrid classes with no override or configuration surface; the empty-array fail-closed behaviour had to move with the constraint |
| `packages/Webkul/Admin/src/Http/Controllers/Contact/Persons/PersonController.php`, `packages/Webkul/Admin/src/Http/Controllers/Lead/LeadController.php`, `packages/Webkul/Admin/src/Http/Controllers/Quote/QuoteController.php`, `packages/Webkul/Admin/src/Http/Controllers/Settings/TagController.php` and `packages/Webkul/Admin/src/Http/Controllers/Api/LeadApiController.php` | The scoped search endpoints and the leads API index apply `bouncer()->constrain()` through the repository query scope, and `LeadController::view()` keeps its redirect for out-of-scope records by asking `RecordAccessPolicy::allows()` | The search, view and API guards are core controller code with no view or config seam that could apply the data scope |
| `packages/Webkul/WhatsApp/src/Services/OutboundReplyService.php` | The reply authorization check delegates to `RecordAccessPolicy::allows()` instead of its own private scope lookup | The scope check sits inside a core service with no override or configuration surface |
| `packages/Webkul/Admin/src/Resources/lang/en/app.php` | Added the `detach` action labels for lead and person tags and the `remove-location` inventory label (`crm-d7g2`, `crm-usyf`). | Laravel package translation overrides read only from the gitignored `lang/vendor` directory, so the package catalogue is the only committable surface. |
| `packages/Webkul/Admin/src/Resources/lang/ar/app.php` | Added Arabic `detach` and `remove-location` labels matching the new English keys. | Laravel package translation overrides read only from the gitignored `lang/vendor` directory, so the package catalogue is the only committable surface. |
| `packages/Webkul/Admin/src/Resources/views/components/modal/confirm.blade.php` | Gave the global confirm dialog `role`, `aria-modal`, labelled and described references, a focus trap that counts native-focusable scrollable regions, Escape handling that consumes the key, and opener focus return (`crm-68gj`). | The confirm dialog is registered as the `v-modal-confirm` component inside the Admin layout; no provider or Brand override can replace that shared component without forking the global emitter contract. |
| `packages/Webkul/Admin/src/Resources/views/components/modal/index.blade.php` | Derived an accessible dialog label from the visible heading, exposed it as `aria-label` on the core modal primitive, made Escape consume the key, and made the Tab trap count native-focusable scrollable regions. | The modal Vue component is defined in this core blade file and every Admin view instantiates it, so fixing the primitive is the only way all callers gain the name. |
| `packages/Webkul/Admin/src/Resources/views/components/drawer/index.blade.php` | Derived an accessible dialog label, added explicit opener support and focus return through `open(returnFocusTo)`, made Escape consume the key, and extended the keyboard trap to count native-focusable scrollable regions (`crm-d05o`). | The drawer Vue component is defined in this core blade file and is shared by inventory and every filter drawer; a view-local override cannot change its focus contract. |
| `packages/Webkul/Admin/src/Resources/views/components/dropdown/index.blade.php` | Added an `ariaLabel` prop and applied it to non-control toggles and unnamed toggle controls so dropdown triggers always have an accessible name. | The dropdown Vue component is defined in this core blade file and its trigger naming is part of the shared component contract, not a per-view surface. |
| `packages/Webkul/Admin/src/Resources/views/products/view/inventory.blade.php` | Replaced the click-only row Assign div and location remove icon with native keyboard buttons, labelled the remove control, passed a stable opener into the inventory drawer, falling back to the always-mounted inventory panel once the Add Warehouse trigger unmounts, and returned focus to Add more after a location row is removed (`crm-usyf`, `crm-d05o`). | The inventory panel markup is the core product view where these controls are rendered; no Brand override or config seam owns the row controls. |
| `packages/Webkul/Admin/src/Resources/views/leads/index/view-switcher.blade.php` | Added translated `aria-label` attributes to both view-switcher anchors and hid their decorative icons (`crm-cm5a`). | The view switcher is a core leads index partial included by the table and kanban toolbars, so its anchor names belong at that source. |
| `packages/Webkul/Admin/src/Resources/views/leads/view.blade.php` | Added the `detach` label to the record-tags island config (`crm-d7g2`). | The island label object is built in the core lead view before the Vue island mounts; there is no override seam between the controller data and this array. |
| `packages/Webkul/Admin/src/Resources/views/contacts/persons/view.blade.php` | Added the `detach` label to the record-tags island config (`crm-d7g2`). | The island label object is built in the core person view before the Vue island mounts; there is no override seam between the controller data and this array. |
| `packages/Webkul/Admin/package.json` | Added `@axe-core/playwright` as a dev dependency for the component accessibility gate. | The package's own manifest is the only place its test dependencies are declared; no view or config surface installs npm packages for it. |
| `packages/Webkul/Admin/package-lock.json` | Locked `@axe-core/playwright` and its `axe-core` dependency for reproducible CI installs. | The lockfile must match its package manifest and is not an overridable surface. |
| `packages/Webkul/Admin/tests/e2e-pw/playwright.axe.config.ts` | Added the Playwright configuration for the fixture axe spec. | The axe spec lives in the Admin package test tree and needs a colocated config; tests have no override seam. |
| `packages/Webkul/Admin/tests/e2e-pw/visual/components/axe.spec.ts` | Added the data-free axe-core accessibility spec over the Ui kit component fixture. | The component fixture and its visual specs live under the Admin package, so the gate belongs alongside them in this test tree. |
| `packages/Webkul/Admin/tests/e2e-pw/tests/keyboard-audit.spec.ts` | Un-pinned the five `test.fixme` cases for `crm-68gj`, `crm-d05o`, `crm-usyf`, `crm-cm5a` and `crm-7722.4` once the primitives and views gained the behaviour. | The pinned browser audit lives in the Admin package test tree and has no override surface. |
| `packages/Webkul/Admin/src/Resources/views/mail/index.blade.php` | Marked the server-rendered Compose button `data-requires-island="mail-inbox"` and `disabled` so it cannot be clicked before the `mail-inbox` island mounts and binds its handler (`crm-7722.5`). | The mail page's Compose button is server-rendered in the core view while the island lives in the Ui package and registers its click handler on mount; no override or config seam can gate the button on the island's mount state. |
| `packages/Webkul/Admin/tests/e2e-pw/pages/MailPage.ts` | Compose helpers wait for the `mail-inbox` island to mount via `waitForIsland` instead of waiting for `mail.list` (`crm-7722.5`). | The mail e2e page object lives in the Admin package test tree and has no override surface. |
| `packages/Webkul/Admin/tests/e2e-pw/pages/LeadPage.ts` | Replaced the lead create/update/delete/search fixed sleeps with waits on the lookup option, Playwright actionability and a `waitForResponse` on `/admin/contacts/persons/search`; the allowlist entries for those sleeps were removed (`crm-7722.5`). | The lead e2e page object lives in the Admin package test tree and has no override surface. |
| `packages/Webkul/Admin/tests/e2e-pw/tests/keyboard-audit.spec.ts` | Dashboard and kanban readiness now await the island mount contract before the existing data-ready checks, and a nested ternary in `snapshot()` was flattened (`crm-7722.5`). | The pinned browser audit lives in the Admin package test tree and has no override surface. |
| `packages/Webkul/Admin/tests/e2e-pw/utils/islands.ts` | Added the shared `waitForIsland` and `waitForAllIslands` Playwright helpers (`crm-7722.5`). | The e2e helper module lives in the Admin package test tree and has no override surface. |
| `packages/Webkul/Admin/src/Http/Controllers/Quote/QuoteController.php` | Clarified the quotes search scope comment (`crm-7722.6`). | Comment-only edit in a core controller with no override surface. |
| `packages/Webkul/Lead/src/Services/MagicAIService.php` | Pointed the extraction failure at the existing `leads.file.empty-content` catalogue key (`crm-7722.6`). | The service is core product code and no override seam replaces its exception text. |
| `packages/Webkul/WhatsApp/composer.json` | Declared the existing `sijilna/laravel-admin` dependency required by `OutboundReplyService`'s `RecordAccessPolicy` use (`crm-7722.6`). | The package manifest is the only place Composer and the package-boundary check read cross-package dependencies, and WhatsApp has no override surface. |

The table lists the rebrand's own core edits. Pre-existing fork work the rebrand
did not touch — `.agents/context/**`, `Makefile`, `scripts/**`, the Playwright
e2e suite, `phpunit.xml`, `CHANGELOG.md`, both CI workflows and `.gitignore` —
is separate; the upstream remote it used to be compared against was retired on
2026-12-19 (`crm-rvj.2`).

## Core edits outside the rebrand — the responsive pass (crm-0b9)

`Core/src/Core.php` (locale-aware `formatDate`), `Attribute/src/Repositories/AttributeValueRepository.php` (date labels),
`Admin/src/DataGrids/Mail/EmailDataGrid.php` (mail dates), `Admin/src/Helpers/Reporting/Lead.php` (chart labels),
plus the 25 Admin views, `assets/css/app.css` and `assets/js/plugins/vee-validate.js` — each in `CHANGELOG.md`.

## Core edits outside the rebrand — the datagrid label search (crm-ald)

`DataGrid/src/Column.php`, `DataGrid/src/DataGrid.php` and `DataGrid/src/ColumnTypes/Text.php`, in
`CHANGELOG.md`: the search box resolves a typed label to the stored identifier the way the cell
already displays it. No override can reach it — `processRequestedFilters()` is a protected method of
the shared base class that every grid inherits, and a whole-file copy of it would fork the base
class that six grids depend on.

## Core edits outside the rebrand — row-action hit areas (crm-beo)

Three Admin views, in `CHANGELOG.md`: `components/datagrid/table.blade.php` (desktop and mobile
card), `activities/index.blade.php` (both) and `contacts/persons/index.blade.php` (both, which
repeats the datagrid's markup verbatim rather than using the component). The row-action span gains
`inline-flex h-11 w-12 items-center justify-center` and loses `p-1.5`, moving its measured box from
36×36 to 48×44 while `text-2xl` keeps the icon at 24px. A whole-file override was rejected because
the defect is one class list on a control the brand does not restyle, and the persons page's copy is
only reachable by editing that page. Three e2e locators matched that span by its exact `@class`
string and now match on `contains(@class,…)` instead: `tests/e2e-pw/pages/settings/{EmailTemplates,Webhooks}Page.ts`
and `tests/e2e-pw/tests/settings/automation/webhook.spec.ts`.

## Core edits outside the rebrand — the import dry run (crm-o62)

`DataTransfer/src/Helpers/Import.php` and `Helpers/Importers/AbstractImporter.php` (the dry-run entry
point and the per-batch aggregation), the three `Helpers/Importers/{Leads,Persons,Products}/Importer.php`
(a `dryRunBatch()` each, plus the `prepareLeads()` extraction that mirrors the two importers already
deciding before writing), `Contracts/Import.php` (declares the `batches()` relation the helper already
called on an empty interface), the `2026_11_29_101500_add_dry_run_columns_to_imports_table` migration,
and `Admin/src/Http/Controllers/Settings/DataTransfer/ImportController.php` with the imports blade and
both `en`/`ar` lang files — each in `CHANGELOG.md`. Undo is not part of this change.

## Core edits outside the rebrand — health and error tracking (crm-bfx)

`bootstrap/app.php` gains `Sentry\Laravel\Integration::handles($exceptions)` inside `withExceptions()`:
the SDK's v4 removes its own error and exception listeners and leaves unhandled exceptions to the
framework, so this one line is the only thing that puts them in Sentry. A service provider cannot wrap
`withExceptions()` — it is called while the application is being configured, before any provider boots.
The same block registers `$exceptions->dontReport(UnhealthyDependency::class)`, so a health probe's own
failure stays out of error tracking; a 60-second poll would otherwise file thousands of events.
`packages/Webkul/Marketing/src/Providers/MarketingServiceProvider.php` gains `->sentryMonitor()` on the
daily `campaign:process` schedule: the schedule is registered inside the provider, so the macro has to be
called there. `routes/console.php` carries `->sentryMonitor()` on `inbound-emails:process` too, which is
safe since `crm-lob`: the command skips the poll for a driver with no pollable mailbox (the sendgrid
default) and exits 0 — see [../errors/observability-alert-traps.md](../errors/observability-alert-traps.md). `Health` itself lives
in `app/Listeners/CheckDependencies.php`, outside core. Each change is in `CHANGELOG.md`.

## Core edits outside the rebrand — session-safe lookup searches (crm-hmwh.1.1)

`bootstrap/app.php` replaces the framework `Illuminate\Session\Middleware\StartSession` in the `web`
group with `App\Http\Middleware\StartSession`, which skips `saveSession()` for `*.search` lookup
routes: a debounced search XHR is read-only and must not age or overwrite the flash a redirect
carries. `packages/Webkul/Admin/src/Resources/views/mail/index.blade.php` drops the duplicate `title`
and `subject` keys from the `mail-inbox` island labels so the list keeps its folder title and the
composer still reads `composeTitle`; both are recorded in `CHANGELOG.md`.

## Core edits outside the rebrand — the quote PDF line-item widths (crm-7d9)

`quotes/pdf.blade.php` declares its eight line-item columns in mm (22/54/21/16/21/22/21/24, summing
to 201mm inside the 577.28pt table) instead of percentages summing to 100%. mPDF shrank the
percentage columns proportionally when a name twice the demo length made the table over-constrained,
hollowing the discount column to ~27pt of content against a ~51pt number token until its digits
broke mid-number; `white-space: nowrap` did not save it, because mPDF breaks the word anyway once
the column is narrower than the token. Absolute widths at the measured minima (a nine-character
amount is 17.9mm at 10pt, the `Discount` header 17.5mm bold) keep every figure token whole while
the elastic name column absorbs the slack, and the demo name still prints on one line. Proved on
the extracted text layer (`QuotePdfTextLayerTest`), not the HTML handed to mPDF.

## Core edits outside the rebrand — the English quote PDF engine (crm-fcr)

`Core/src/Traits/PDFHandler.php` gains an opt-in `forceMpdf` on `downloadPDF()`/`renderPdfContent()`;
`Admin/src/Http/Controllers/Quote/QuoteController.php` (print) and `Lead/QuoteController.php` (emailed
attachment) pass it, and `quotes/pdf.blade.php` right-aligns its English totals block under mPDF
(`margin-left: auto`, 280px). The English quote document drew with dompdf, which filled a wrapped
Arabic value's lines left to right so it read backwards; mPDF orders the lines. No override can
reach the branch — it sits in the shared trait both quote controllers inherit.

### Why the locale values are edited in place

`Illuminate\Translation\FileLoader::loadNamespaceOverrides()` merges each
override file with `array_replace_recursive($output, $this->files->getRequire($file))`.
That iterates the *override* array's keys, so an override can replace a value
but can never delete a key.

**The shipped mechanism, settled 2026-10-17.** Each of the 23 vendor-branded
keys returns to its original position in each of the eight locales, carrying
that locale's own **pre-rebrand translation** — the text at `bf545355` — with
the vendor token inside the value replaced by the Sijilna brand (the vendor's
product name, company name and web domains → `Sijilna` / `mohamedlabs.com`;
case-insensitively; never in a key name). Nothing is machine translated and no
locale value is copied from English.

Both parity checks pass with no locale edit (measured then through `lang.spec.ts`,
since retired for `tests/Feature/Lang/LocaleParityTest.php`): key parity holds
because every key is back, and `no locale falls further behind English` holds
because each locale's wording differs from English — measured 2026-10-17 as
exactly the recorded `BACKLOG` (`ar` 1, `pt_BR` 46, `tr` 23, `vi` 41, else 0).

Two earlier mechanisms are withdrawn: **deletion** (failed the parity test on
every missing key) and **English-value rewrites** (restored parity, pushed all
eight locales past `BACKLOG`).

**Honest cost.** The rebrand changed the English wording of 22 keys (8 Admin,
14 Installer — `git diff --numstat bf545355 132393d5` = 8/8 and 14/14), so
176 locale-key pairs (22 × 8) keep the older phrasing re-branded and drift from
the new English until reviewed. No reviewer for those languages exists here.

The `upstream` remote is retired (2026-12-19), so nothing restores the vendor
values automatically; `tests/Feature/RebrandRegressionTest.php` is the guard
that turns a reintroduction into a visible test failure instead of a silent
regression.

**crm-941 is satisfied in substance — operator ruling, 2026-10-17.** The layer
exists (`packages/Sijilna/Brand` plus the provider) and per-client branding is
configuration, so these 21 core Webkul edits are unavoidable, not an oversight.

## Core edits outside the rebrand — P3/P8 view data and Kanban read model (crm-dkbh.1)

`packages/Webkul/Admin/src/Providers/AdminServiceProvider.php` registers `AdminViewComposer` for the admin and web-form views; `packages/Webkul/Admin/src/Http/Controllers/Lead/LeadController.php` delegates `get()` to the new `LeadKanbanBoard` read model and sets `entity_type` explicitly in `store()`, `update()` and `updateAttributes()`; `packages/Webkul/Admin/src/Http/Controllers/Settings/WebFormController.php` supplies the web-form edit attribute rows. Repository calls were removed from 28 Admin/WebForm Blade views, and relationship queries were moved out of `leads/view/quotes.blade.php` and `settings/web-forms/edit.blade.php` (two additional views). No override could reach these: the repository and relationship calls sat in shared page and component views, and the Kanban query and serialization contract live in the controller/read model. Full details and verification are in `CHANGELOG.md`.

## Core edits outside the rebrand — the shared inbound email store (crm-968.1)

`Email/src/InboundEmailProcessor/` gains `InboundMessage` (the normalised DTO both adapters
build) and `InboundMessageStore` (dedup by Message-ID, thread match via To → In-Reply-To →
References resolved to the thread root, lead/person inheritance from that root, person-by-sender
linking, HtmlFilter sanitisation, and the `uploads.mail_attachment_max_kb` cap). Both processors
delegate to the store: `WebklexImapEmailProcessor` maps folder/flags/date/IMAP attachments, and
`SendgridEmailProcessor` maps the mailparse `Parser` output and converts its helper attachments to
`UploadedFile` for `AttachmentRepository`. `Contact/src/Repositories/PersonRepository.php` gains
`findByEmailAddress()` (exact, case-insensitive), extracted from the WebForm controller, which and
`LeadCaptureService` now delegate to. No branding surface is touched; this is recorded because the
processors and both WebForm call sites are core upstream files. Slice 2 (crm-968.2) then hardened
the IMAP processor in the same core package: lazy connection, folder allow-list and poll window,
per-message error isolation, `validate_cert` parsing that falls back on a stored empty value, the
IMAP password field removed from `Admin` core config with a migration deleting its stored rows
(the password now comes from `IMAP_PASSWORD` only), flat `reference_ids`, unknown folders filed
as inbox, the poll scheduled `withoutOverlapping()`, and `inboundParse()` resolving the Sendgrid
processor explicitly. Live mailbox proof stays with crm-968.4.

## Overtaken — `CHANGELOG.md` is edited

Recorded untouched on 2026-10-17; it is not. Every change gets an entry under the
topmost unreleased heading, which is where the edits above are described.

## Accepted residuals — do not re-file these as bugs

The operator reviewed and accepted these five; none of them is a reachable brand
surface. **The list is exactly five.** The installer's outbound vendor POST is
*not* on it: it was never accepted and is now fixed — see the next section.

1. **The installer's cloud-hosting advert and ASCII banner.**
   `ComposerEvents::cloudHostingBox()` (`ComposerEvents.php:35–41`) prints a
   console promo box now linking the owned root domain,
   and `Installer/src/Templates/on-boarding.php:13,16` is the ASCII vendor
   name banner. Both are console output from a `composer create-project` hook, so no
   view, config or route surface reaches them. **Accepted as written** — the
   copy deck §2.7 rows for them are withdrawn, not pending.
2. **The `storage_path('installed'/'installing')` marker filenames.** Written
   and read in `DatabaseManager`, `InstallerController`, `CanInstall` and the
   `sijilna:install` command. Local state markers, not user-facing text;
   renaming them would break upgrade compatibility.
3. **The vendor logo route and controller.** The core class
   (`Webkul\Installer\Http\Controllers\ImageCacheController`) is present but
   **unreachable**: `BrandingServiceProvider` registers the same `cache/{filename}`
   URI and `image_cache` name, and `RouteCollection` indexes routes by method +
   URI, so the provider's handler wins and no admin page reaches the vendor host.
   The residual is the presence of the unused class, not the network fetch.
4. **The `sijilna:*` command signatures.** `sijilna:version` and
   `sijilna:install` keep their names because provisioning and operator
   runbooks call them by name.
5. **The info toast's `#0E90D9` severity tint.** Accepted 2026-10-17 by the
   operator. `Admin/src/Resources/views/components/flash-group/item.blade.php`
   hardcodes `#0E90D9` three times (131, 133, 135) as the info toast severity — a
   `border-left: 8px solid` plus its `icon:` and `stroke:`. It is a generic alert
   severity, not a brand mark: `/admin/login` returns `200` with
   `--brand-color: #0B3C5D`. No config key reaches it, and removing it needs a
   core edit or a copy of an unrelated ~60-line component — neither worth it for
   a generic alert severity.

## Fixed, not accepted — the installer's outbound vendor call

`Webkul\Installer\Listeners\Installer@installed` POSTed the installing
administrator's name, email and site domain to
the vendor updates endpoint. The operator chose to stop all
outbound vendor contact, so this is **fixed**, never one of the five above.

- **Mechanism.** `BrandingServiceProvider::boot()` calls
  `Event::forget('sijilna.installed')` in `disableVendorInstallTelemetry()`. The
  event's one listener is registered by
  `Webkul/Installer/src/Providers/InstallerServiceProvider.php:38`, which boots
  *before* the fork's provider, so the listener is bound when the fork forgets
  it.
- **The core listener class still exists but is never invoked**, so nothing
  calls `installed()`; deleting it or the `Event::listen()` line would be a core
  edit, which is why the fork owns the one-line `forget`.
- **Not merge debt** — no second core change; a reintroduced listener is
  caught by `tests/Feature/VendorTelemetryTest.php`.

## Deliberately unchanged — two additions

PHP namespaces, `packages/Webkul/**` paths, module and dependency composer
names, the `vendor/` tree and `config/sijilna-vite.php` are covered above and not
repeated. Two more belong on that list:

- **Internal identifiers** — key names such as `sijilna-info`, the
  `images/sijilna-logo.svg` filename, route names such as `image_cache`. Only the
  translated *values* reach a user.
- **The package-generator `require-dev` dependency** — a real composer
  dependency, not a rebrand surface.

## Legal basis

The upstream CRM is MIT licensed, so forking and rebranding are permitted —
see `LICENSE` and `THIRD-PARTY-NOTICES.md`. MIT grants **no trademark rights**,
so the upstream name must never be used in any way that implies this product is
official, endorsed or sponsored by Webkul Software.

## Written allowlist for crm-rvj (audit of 2026-12-16)

Epic `crm-rvj` requires that a grep across user-facing surfaces returns no
upstream vendor branding outside PHP namespaces and `vendor/`, and that what
may remain is written down here. This section is that allowlist: every
category below is permitted to keep matching, with its reason. Anything that
matches outside these categories on a surface a user, a mail recipient or a
PDF reader can see is a defect, and `tests/Feature/RebrandRegressionTest.php`
is the regression gate that fails on it.

### How the audit was run

- Effective Blade/Vue surfaces: every tracked `*.blade.php`/`*.vue` file,
  with core files that have a `packages/Sijilna/Brand/` override treated as
  shadowed (the override is what renders). Remaining hits were only the
  internal identifiers in category 3 below.
- Lang values, not keys: every string value in the Admin and Installer
  `app.php` files for all ten locales (`en`, `ar`, `es`, `fa`, `ja`, `ko`,
  `pt_BR`, `tr`, `vi`, `zh_CN`) was checked for the vendor names
  (case-insensitive). Result: zero values. Keys such as `sijilna-info` keep
  their names; only values reach a user.
- Repo identity: a case-insensitive `git grep` for the vendor names over
  `README.md`, `composer.json` and `.env.example` returns only categories 1, 3, 5, 6 and 8 below (internal paths, command
  and environment-variable names, legal attribution and provenance wording);
  `.env.example` returns nothing.
- Mail, PDF and favicon: the email layout, login/session, error, help,
  installer and web-form layouts render through Brand overrides; the quote
  PDF prints the Sijilna wordmark; the favicon is served from
  `sijilna-mark-favicon.svg`. The dashboard PDF brand mark is pinned by
  `RebrandRegressionTest`.
- Rendered proof: `RebrandRegressionTest` renders the admin login page and
  the public web form (and its embed script) through the HTTP kernel and
  asserts no vendor mark survives. Served-page evidence against a running
  instance belongs to the retirement slice (`crm-rvj.2`).

### What may remain, and why

1. **PHP namespaces, `packages/Webkul/**` paths and composer dependency
   names.** Excluded by the epic itself; renaming them is a later,
   separately approved step (`crm-rvj.3`), never part of de-branding.
2. **The `vendor/` tree and `config/sijilna-vite.php`.** Third-party code and
   a build-config filename; neither renders user-facing text.
3. **Internal identifiers inside effective blades.** Class strings such as
   `app('Webkul\Attribute\Repositories\AttributeRepository')`, `use`
   statements, translation-key names (`sijilna-info`, `sijilna-logo`),
   HTML/`@php` comments and a TODO mention. None is visible text: the
   translated values behind those keys carry the Sijilna brand.
4. **Shadowed core blades.** Core copies under a Brand override (for example
   the core installer blade's `images/sijilna-logo.svg` reference and the
   core session blades' vendor links) still contain vendor marks, but the
   override is what renders. The regression test scans the effective file
   and fails if an override is deleted, because the scan then falls back to
   the core copy.
5. **Legal attribution.** `LICENSE` retains the Webkul Software copyright as
   MIT requires, and the README "Licence and attribution" section names the
   upstream origin while stating no affiliation or endorsement. That is a
   legal notice, not branding.
6. **Provenance wording in repo identity.** The README "Licence and attribution"
   section describes where the code came from. The `composer.json` description
   is first-party — `Sijilna — a self-hosted, Arabic-first CRM and sales
   platform.` — since the retirement slice `crm-rvj.2`, and the package name is
   `sijilna/crm`.
7. **The five accepted residuals** listed above (installer console advert
   and banner, `storage_path` marker filenames, the unreachable vendor logo
   route/controller, the `sijilna:*` command signatures, and the info
   toast's `#0E90D9` severity tint). The list stays exactly five; the
   installer's outbound vendor POST is fixed, not residual.
8. **Internal documents, tests and scripts.** `.agents/context/**`,
   `AGENTS.md`, this guide, the brand package README, test fixtures and
   operator scripts name the upstream project when recording what was
   changed or how the machinery works. They are not shipped to end users.

## Related

- Core-edit rule, retired 2026-11-01 → `AGENTS.md` (fork-specific project section)
- Attribution and dependency licences → `THIRD-PARTY-NOTICES.md`
- Branch model, and the retired upstream remote → [../operations/environment-and-deployment.md](../operations/environment-and-deployment.md)

## Core edits outside the rebrand — Twenty rebuild slice 7 (crm-2v0t.3.1)

Deliberate core view rewrites for the activities, calendar and mail slice, each recorded in
`CHANGELOG.md`: `activities/index.blade.php` and `activities/edit.blade.php` (page header, view switch,
edit layout, participants island), `components/activities/index.blade.php` (activity timeline islands
plus server-rendered extra-type panels), `mail/index.blade.php` (folder nav, compose trigger, mail inbox
island), `mail/view.blade.php` (mail thread, composer and link side panel islands with the pre-rendered
`view_render_event` marker positions), `components/tags/index.blade.php` (aria-label on the tag dropdown
toggle), and `en`/`ar` `app.php` (new calendar chrome, view-switch and mail-view labels). Every key
route, controller, AJAX payload and `view_render_event` hook stays in place; the legacy
`components/activities/actions/{activity,note,file,mail}` modals are still the live create forms and are
used by the rebuilt timeline.

## Core edits outside the rebrand — personal API tokens (crm-wbjd)

Deliberate core edits for Sanctum personal access tokens and the authenticated API, each recorded in
`CHANGELOG.md`: `bootstrap/app.php` registers Sanctum's `abilities`/`ability` middleware aliases and
renders `api/*` exceptions as JSON; `packages/Webkul/Admin/src/Exceptions/Handler.php` passes API
authentication and authorization failures through as 401/403 JSON; `packages/Webkul/Admin/src/Config/{acl,menu}.php`,
`Routes/Admin/settings-routes.php`, `routes/breadcrumbs.php` and the ten Admin locale files gain the
Settings → User → API Tokens screen and its `settings.user.api_tokens*` permissions; new
`Admin/src/Http/Controllers/{Settings/ApiTokenController,Api/UserApiController,Api/LeadApiController}.php`,
`Admin/src/Http/Middleware/EnsureApiUserActive.php`, `Admin/src/Support/ApiAbilities.php` and
`Admin/src/Resources/views/settings/api-tokens/{index,create}.blade.php` carry the screen and endpoints;
`routes/api.php` replaces the dead `auth:api` route with the two `auth:sanctum` routes, `config/sanctum.php`
clears the session guard list so the token API is bearer-only, and `app/Providers/AppServiceProvider.php`
registers the `api-tokens` per-token rate limiter. The settings screen is Admin-only because packages
without views keep their strings in Admin, and the exceptions handler is the shared exception boundary
that turned API 401/403 into 500 HTML.

## Core edits outside the rebrand — datagrid grid semantics (crm-42p8)

Deliberate core view edits for the datagrid accessibility follow-up, each recorded in `CHANGELOG.md`:
`components/datagrid/table.blade.php` (role `grid`/`row`/`columnheader`/`gridcell`, `aria-sort` from a
`sortState()` method, and a native button inside sortable column headers) and the seven legacy settings
grid views — `settings/{groups,sources,tags,types,users,marketing/campaigns,marketing/events}/index.blade.php`
(row/cell roles on their custom body templates and `role="button"` + `tabindex="0"` + Enter/Space handlers
with translated labels on their desktop and card action links). The legacy table is the shared component
these settings grids render through `components/datagrid/legacy.blade.php`; a Brand override would fork
that include tree for every settings screen, and ARIA roles and keyboard handlers belong in the markup
they describe.

## Core edits outside the rebrand — dropdown keyboard accessibility (crm-w9i4)

Deliberate core view edits recorded in `CHANGELOG.md`: `components/dropdown/index.blade.php`
(toggle ARIA/keyboard handling, Escape/Tab focus return, arrow navigation on the shared
`v-dropdown`), `components/dropdown/menu/item.blade.php` (focusable `menuitem` defaults),
`components/layouts/index.blade.php` (adds the `input.peer:focus-visible+label` focus-ring
selector, mirrored in the `packages/Sijilna/Brand` layout override),
`settings/webhook/{create,edit}.blade.php` (non-button toggles to buttons; menu spans to
focusable menuitems), `settings/web-forms/{create,edit}.blade.php` (focusable menuitems),
`components/datagrid/toolbar/{filter,mass-action,pagination}.blade.php` and
`components/datagrid/table.blade.php` (focusable menu options / shared menu-item key
routing) and `components/tags/index.blade.php` (focusable menu options, search refocus
and toggle types). Routes, AJAX payloads and `view_render_event` hooks are unchanged.

## Core edits outside the rebrand — hidden controls keyboard accessibility (crm-lts2)

Deliberate core view edits recorded in `CHANGELOG.md`: `components/tree/{checkbox,radio}.blade.php`,
`activities/datagrid/is-done.blade.php`, `leads/index/kanban/card-settings.blade.php`,
`settings/web-forms/{create,edit}.blade.php` and the settings index views `settings/{groups,tags,types,sources,users,marketing/events,marketing/campaigns}/index.blade.php`
convert the remaining `peer hidden` inputs to `peer sr-only` and add translated `aria-label`s where no
visible label provides the name; `components/datagrid/toolbar/filter.blade.php` turns its click-only
filter trigger, clear-all wrappers, back arrow, saved-filter row/delete, remove-value icons and quick
filter options into native buttons with translated labels; `components/datagrid/toolbar/mass-action.blade.php`
turns its clear-selection icon into a labeled native button; `components/datagrid/table.blade.php` adds the
translated select-record label to its desktop and mobile row checkboxes; `components/accordion/index.blade.php`
turns the accordion header into a native button with `aria-expanded`/`aria-controls` and unique panel ids.
Routes, AJAX payloads and
`view_render_event` hooks are unchanged. New verification: `tests/Feature/KeyboardAccessibilityTest.php`
rendered-DOM cases and `packages/Webkul/Admin/tests/e2e-pw/tests/keyboard-controls.spec.ts`.

## Core edits outside the rebrand — synchronous mail (crm-ky3s)

Deliberate core edits recorded in `CHANGELOG.md`: six files replace `Mail::queue()` with
synchronous `Mail::send()` — `packages/Webkul/Automation/src/Helpers/Entity/{Activity,Lead,Person,Quote}.php`
(seven call sites: two each in `Activity`, `Lead` and `Quote`, one in `Person`),
`packages/Webkul/Marketing/src/Helpers/Campaign.php` and
`packages/Webkul/Admin/src/Http/Controllers/Settings/UserController.php` (one each, nine in
total) — and
`packages/Webkul/Marketing/src/Console/Commands/CampaignCommand.php` now returns
`Command::FAILURE` (exit 1) when campaign processing throws instead of swallowing the error
and exiting 0. The call sites are the send path itself: queued mail hides a broken relay as
an eventual `failed_jobs` row while the request or scheduled command reports success, and
`Mail::send()` is the only way to make delivery happen in that caller; the Automation
swallow is kept (the transport still logs at `ERROR` before re-throwing), while the campaign
command's failure has to reach the scheduler's `sentryMonitor()`. No config, view or provider
seam can change a `Mail::queue()` call inside these helpers or the exit code of the command.

## Core edits outside the rebrand — record-level authorization policy (crm-0u4g)

Deliberate core edits recorded in `CHANGELOG.md`: new `packages/Webkul/Admin/src/Policies/RecordAccessPolicy.php`
centralises the authorized-user-id scope, single-record `allows()`/`authorize()` and collection `filter()`
with an `allowUnowned` flag for unlinked mail; `Admin/src/Providers/AdminServiceProvider.php` registers
the policy's `access-record` gate ability; `Admin/src/Bouncer.php` accepts an optional acting user
(`getAuthorizedUserIds(?User $user = null)`), returns `[]` with no signed-in user, and delegates group
scope to the user-aware `User/src/Repositories/UserRepository.php::getCurrentUserGroupsUserIds($user = null)`.
`Admin/src/Http/Controllers/Controller.php` delegates `preventUnauthorizedAccess()` and
`filterAuthorizedRecords()` to the policy with a `recordAccessUser()` seam; `Admin/src/Http/Controllers/Mail/EmailController.php`
delegates `preventUnauthorizedMailAccess()` and `filterAuthorizedMails()` with `allowUnowned: true` so
unlinked mail stays writable; and `Admin/src/Http/Controllers/Api/LeadApiController.php` drops its private
scope duplicate and constrains the leads query with `bouncer()->constrain($query, 'leads.user_id', $user)`
for the token-authenticated user. Fail-closed scope guards
now compare the authorized-user-id result against `null` instead of truthiness, so an empty scope (`[]`)
still applies `whereIn` instead of unrestricted access in the repositories `Activity/src/Repositories/ActivityRepository.php`,
`Attribute/src/Repositories/AttributeRepository.php` and `Lead/src/Repositories/LeadRepository.php`;
the controllers `Admin/src/Http/Controllers/Contact/Persons/PersonController.php`,
`Admin/src/Http/Controllers/Lead/LeadController.php`, `Admin/src/Http/Controllers/Quote/QuoteController.php`
and `Admin/src/Http/Controllers/Settings/TagController.php`; and the datagrids
`Admin/src/DataGrids/Activity/ActivityDataGrid.php`, `Admin/src/DataGrids/Contact/OrganizationDataGrid.php`,
`Admin/src/DataGrids/Contact/PersonDataGrid.php`, `Admin/src/DataGrids/Lead/LeadDataGrid.php`,
`Admin/src/DataGrids/Quote/QuoteDataGrid.php`, `Admin/src/DataGrids/Settings/RoleDataGrid.php`,
`Admin/src/DataGrids/Settings/TagDataGrid.php` and `Admin/src/DataGrids/Settings/UserDataGrid.php`.
The shared base controller, Bouncer, providers and every repository/datagrid/controller in the query
path are core classes with no view or config override seam. The current entry point for that scope is
`Bouncer::constrain()`, one helper that owns the `null`/`[]`/ids contract.

## Core edits outside the rebrand — thin controllers and explicit input requests (crm-e0ck)

Deliberate core edits recorded in `CHANGELOG.md`: 27 new FormRequest classes under
`packages/Webkul/Admin/src/Http/Requests/` (`AccountForm`, `ActivityForm`, `ApiTokenForm`,
`AttributeDefinitionForm`, `CampaignForm`, `EmailForm`, `EmailTemplateForm`,
`GoogleContactExportForm`, `GroupForm`, `ImportForm`, `InventoryForm`, `LoginForm`,
`MarketingEventForm`, `OrganizationForm`, `PersonForm`, `ProductForm`, `QuoteForm`, `RoleForm`,
`SavedFilterForm`, `SourceForm`, `StoreUserRequest`, `TagForm`, `TypeForm`, `UpdateQuoteRequest`,
`WarehouseForm`, `WebFormSettingsForm`, `WorkflowForm`) now own the admin store/update validation
that sat inline in controller bodies, and `AttributeForm` and its entity-specific subclasses carry
the attribute rules and `entity_type` scoping; the Admin controllers that type-hint them — quote,
product, person, organization, warehouse, activity, mail and lead mail, attribute, import, user,
role, group, tag, source, type, email template, web form, workflow, marketing campaign and event,
saved filter, API token, Google contact export, account and session — take the request instead of
calling `$this->validate(request(), …)`. The quote, product, person, organization and warehouse
controllers no longer write `entity_type` into the shared request in their constructors and add it
to the payload they hand their repository instead, so a nested or later request cannot inherit
another controller's entity type; `AttributeDefinitionForm`'s update `code` uniqueness rule scopes
to the stored attribute's `entity_type` and ignores the edited row. Validation for user update and
import update stays inline after their privilege and existence guards, and quote update item
validation stays after the ownership guard, so an invalid payload still gets 401/404 first.
The controllers, the request classes and the repositories they call are core classes with no view,
config or provider seam: validation rules and request mutation live inside controller bodies that
a package override cannot wrap.
