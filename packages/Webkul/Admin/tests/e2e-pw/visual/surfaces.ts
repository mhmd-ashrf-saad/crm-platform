import type { Page } from "@playwright/test";

/**
 * The visual-regression baseline matrix: which surfaces are photographed, at which widths, in which
 * colour mode.
 *
 * This file is the single source of truth for the matrix. `visual.spec.ts` captures from it, and
 * `inventory.spec.ts` writes the coverage ledger from it, so a surface cannot be photographed and
 * then forgotten in the inventory (or the other way round).
 *
 * Three decisions are baked in here, each because the alternative was wrong:
 *
 * 1. **The locale is asserted, never pinned.** `fixtures/pinUiLocale.ts` — the e2e suite's own pin —
 *    writes `core_config` before the run and restores it afterwards. That is a database write this
 *    harness must not make (`crm-7qu.2`: "must not mutate data beyond a login"), so the visual
 *    config deliberately omits the pin. What replaces it is an assertion: every capture reads
 *    `<html lang>` and fails if it is not `VR_LOCALE`. A baseline captured in one language and
 *    compared against another is not a visual regression, it is a mistake, and it has to be loud.
 *
 *    The default is `ar` because that is what this instance serves — `core_config
 *    general.general.locale_settings.locale` is `ar` and `.env` carries `APP_LOCALE=ar`. It is also
 *    the product's primary language: Sijilna is Arabic-first, and an English baseline of an
 *    Arabic-first CRM would hide half of what a rebrand changes (direction, wrapping, icon flips).
 *
 * 2. **Dark mode is a cookie, not a click.** `darkMode: 'class'` is enabled, and the class is
 *    server-rendered from the `dark_mode` cookie (`components/layouts/index.blade.php:4`), which the
 *    header's `v-dark` component writes on toggle. Setting the cookie and reloading therefore
 *    produces the same document the product produces, without depending on a click landing on a
 *    hydrated component — and it works identically for surfaces that have no toggle on screen.
 *
 * 3. **Widths a surface does not have are declared, not faked.** The desktop sidebar is
 *    `max-lg:hidden`: it does not exist at 360 or 768, and screenshotting it there is impossible.
 *    Rather than inventing a substitute and calling it the sidebar, each surface declares the widths
 *    it is captured at, and `check-coverage.mjs` prints that declaration next to the files on disk
 *    so the ragged edges are visible instead of silent.
 */

export const MODES = ["light", "dark"] as const;

export type VrMode = (typeof MODES)[number];

export const WIDTHS = [360, 768, 1440] as const;

export type VrWidth = (typeof WIDTHS)[number];

/**
 * One viewport height for every width.
 *
 * Full-page captures do not depend on it, and the two element captures (header, sidebar) are
 * cropped to their own box. A single height keeps the browser context identical across cells, which
 * is one less variable between two runs that have to be pixel-identical.
 */
export const HEIGHT = 900;

export const VR_LOCALE = process.env.VR_LOCALE ?? "ar";

/** The width below which the desktop sidebar is hidden (`max-lg` on `#admin-sidebar`). */
export const DESKTOP_SIDEBAR_FROM: VrWidth = 1440;

export type VrSurface = {
    /** Stable identifier; also the directory and the file-name stem of every baseline. */
    slug: string;

    /** What the surface is, in words, for the inventory. */
    label: string;

    /** `page` = full-page screenshot, `element` = a crop of one element. */
    kind: "page" | "element";

    /** Required when `kind` is `element`. */
    selector?: string;

    /** The path opened before `prepare` runs. Always instance-independent. */
    path: string;

    /** Captured in a context with no session, because the page is what an anonymous visitor sees. */
    anonymous: boolean;

    /** The widths this surface exists at; see decision 3 above. */
    widths: readonly VrWidth[];

    /** Extra quiet time after the network settles, for surfaces with scripted motion. */
    settleMs?: number;

    maskSelector?: string;

    /**
     * Interaction that has to happen before the capture, and that may navigate the page itself.
     *
     * A click-through rather than a hardcoded id: record ids differ between this instance and a
     * fresh one, and a baseline that only matches one database is not a baseline.
     */
    prepare?: (page: Page) => Promise<void>;

    /**
     * Whether the `dark` class lands on `<html>` for this surface, so the mode can be asserted.
     *
     * The anonymous pages (login, forgotten and reset-password, plus the error view) render inside
     * `components/layouts/anonymous.blade.php` and the public web form inside the WebForm layout;
     * both layouts server-render the class from the `dark_mode` cookie exactly as the authenticated
     * admin layout does (crm-ei8), so every surface is asserted rather than assumed.
     */
    honoursDark: boolean;

    /**
     * Set when `dark_mode` changes the pixels without ever setting the `dark` class — the case where
     * two different-looking baselines would otherwise be reported as an identical document.
     */
    darkNote?: string;

    /**
     * Why this surface is declared but not captured.
     *
     * A skipped cell is skipped out loud: the reason is printed by the runner, written into
     * `INVENTORY.md`, and counted separately by `check-coverage.mjs`. Declaring a surface and then
     * omitting it silently is the one thing this file exists to prevent.
     */
    skip?: string;
};

/**
 * A reset-password link, as Laravel issues it: `/admin/reset-password/{token}`.
 *
 * The token only has to be present for the route to match — `ResetPasswordController@create` renders
 * the form and the token is submitted back, it is not validated until submission. A fixed literal
 * therefore makes the URL deterministic, which is exactly what a baseline needs.
 */
const RESET_TOKEN = "c3f1d4e5a6b7c8d9e0f1a2b3c4d5e6f7a8b9c0d1";

/**
 * The filter drawer's toggle.
 *
 * Structural rather than textual: the button's label is translated, and its `bg-sky-100` in light
 * mode is the design-system colour the rebrand is going to change. Matching the class here is a
 * deliberate exception — this harness photographs the classes, so a locator that survives a palette
 * change is worth more than one that survives a class change. It is scoped to the datagrid toolbar
 * and takes the first match, which is the filter control on every listing rendered by
 * `components/datagrid/toolbar/filter.blade.php`.
 */
const FILTER_DRAWER_TOGGLE = 'div[class*="bg-sky-100"][class*="cursor-pointer"]';

/** The desktop sidebar, present at `lg` and above only. */
const DESKTOP_SIDEBAR = "#admin-sidebar";

/** The mobile sidebar's toggle, `lg:hidden`, in the admin header. */
const MOBILE_SIDEBAR_TOGGLE = "header i.icon-menu";

/**
 * The dashboard's date window, pinned through the query string.
 *
 * Without it every dashboard capture is a photograph of *today*: the range control renders
 * `8 October 2026 – 8 November 2026`, the "leads over time" chart draws the last N days, and the
 * report figures are computed over that window. A baseline captured on one day would therefore fail
 * the next morning with no code change anywhere — the worst possible failure for a gate, because it
 * teaches people to re-baseline on reflex.
 *
 * `AbstractReporting::setStartDate()` reads `request()->date('start')` and `request()->date('end')`,
 * so the window is pinned the same way the product's own date filter pins it. The dates are fixed
 * literals in the past: `setEndDate()` refuses a future end date and would silently clamp it to
 * `now()`, which would put today back into the baseline.
 */
const DASHBOARD_WINDOW = { start: "2026-10-01", end: "2026-10-31" };

const DASHBOARD_PATH = `/admin/dashboard?start=${ DASHBOARD_WINDOW.start }&end=${ DASHBOARD_WINDOW.end }`;

/**
 * The drawer's own panel: `z-[10003]` **and** the `m-3` inset that only the panel carries.
 *
 * `z-[10003]` alone is not enough. The dashboard also renders a toast container with that class,
 * first in document order, and it is `hidden` while there is nothing to say. `.first()` therefore
 * matched an invisible element and the drawer's `waitFor(visible)` burned its full timeout on a
 * drawer that had actually opened — measured, four cells, 13-15s each.
 */
const DRAWER_PANEL = 'div[class*="z-[10003]"][class*="m-3"]';

/**
 * The term filled into the mega-search modal.
 *
 * `تجديد` — "renewal" — matches exactly two demo leads by title (`تجديد رخصة إدارة العملاء …`,
 * `تجديد سنوي و5 مستخدمين …`) and two quotes by subject on the `DemoSeeder` dataset, giving section
 * counts of 2/2/0/0/0/0: two real rows to gate and every badge state (active, inactive-with-count,
 * zero) on screen at once. It is tied to those fixtures the way the dashboard window is tied to its
 * dates, and for the same reason: a baseline needs a fixed panel, not a plausible one. The earlier
 * choice, `example`, matched addresses on an older seed whose persons search no longer queries the
 * email attribute, so on today's dataset it photographed the empty state and gated no rows at all.
 */
const MEGA_SEARCH_TERM = "تجديد";

/**
 * The mega-search modal's own panel: the teleported `max-w-[640px]` card inside the backdrop.
 *
 * The panel, not the page, is the surface — the entry below says why. Only the desktop component
 * renders this modal (the mobile header search has no Ctrl/⌘ K modal), so the selector is unique
 * at every width.
 */
const MODAL_PANEL = 'div[class*="max-w-[640px]"]';

/**
 * Wait for the first *visible* match of a selector.
 *
 * `locator.filter({ visible: true })` rather than `:visible` in the selector: the admin's class names
 * contain bracketed arbitrary values (`z-[10003]`), and mixing those with pseudo-classes is the kind
 * of selector that works until a class name changes.
 */
async function waitForVisibleFirst(page: Page, selector: string): Promise<void> {
    await page
        .locator(selector)
        .filter({ visible: true })
        .first()
        .waitFor({ state: "visible", timeout: 15_000 });
}

/**
 * Every surface the rebrand touches, per `crm-7qu.2`.
 *
 * Email templates and PDFs are deliberately absent: they are not browser surfaces. `README.md`
 * records how they are baselined instead, so they are not silently dropped.
 */
export const SURFACES: readonly VrSurface[] = [
    {
        slug: "login",
        label: "/admin/login",
        kind: "page",
        path: "/admin/login",
        anonymous: true,
        widths: WIDTHS,
        honoursDark: true,
    },
    {
        slug: "forget-password",
        label: "/admin/forget-password",
        kind: "page",
        path: "/admin/forget-password",
        anonymous: true,
        widths: WIDTHS,
        honoursDark: true,
    },
    {
        slug: "reset-password",
        label: "/admin/reset-password/{token}",
        kind: "page",
        path: `/admin/reset-password/${RESET_TOKEN}`,
        anonymous: true,
        widths: WIDTHS,
        honoursDark: true,
    },
    {
        slug: "error-404",
        label: "the 404 page (public request, error view)",
        kind: "page",
        path: "/admin/this-route-does-not-exist",
        anonymous: true,
        widths: WIDTHS,
        honoursDark: true,
    },
    {
        slug: "dashboard",
        label: "/admin/dashboard — cards and charts, over a pinned 2026-10-01…2026-10-31 window",
        kind: "page",
        path: DASHBOARD_PATH,
        anonymous: false,
        widths: WIDTHS,
        honoursDark: true,
        /**
         * The dashboard's charts animate in with JavaScript, which `animations: "disabled"` cannot
         * pause: that option only settles CSS animations and transitions. Without a wait the capture
         * lands mid-draw and two runs differ. 1200ms is longer than the longest chart transition
         * (~750ms) and is the only timing allowance in the harness.
         */
        settleMs: 1200,
    },
    {
        slug: "header",
        label: "the admin header, cropped",
        kind: "element",
        selector: "header",
        path: DASHBOARD_PATH,
        anonymous: false,
        widths: WIDTHS,
        honoursDark: true,
    },
    {
        slug: "sidebar",
        label: "the desktop sidebar, cropped",
        kind: "element",
        selector: DESKTOP_SIDEBAR,
        path: DASHBOARD_PATH,
        anonymous: false,
        widths: [DESKTOP_SIDEBAR_FROM],
        honoursDark: true,
    },
    {
        slug: "mobile-sidebar",
        label: "the mobile sidebar drawer, open",
        kind: "page",
        path: DASHBOARD_PATH,
        anonymous: false,
        widths: [360, 768],
        honoursDark: true,
        prepare: async (page: Page) => {
            await page.locator(MOBILE_SIDEBAR_TOGGLE).first().click();

            await waitForVisibleFirst(page, DRAWER_PANEL);
        },
    },
    {
        slug: "datagrid-listing",
        label: "/admin/leads?view_type=table — a datagrid listing",
        kind: "page",
        path: "/admin/leads?view_type=table",
        anonymous: false,
        widths: WIDTHS,
        honoursDark: true,
    },
    {
        slug: "record-detail",
        label: "the first lead's detail page (reached at /admin/leads/view/{id})",
        kind: "page",
        path: "/admin/leads?view_type=table",
        anonymous: false,
        widths: WIDTHS,
        honoursDark: true,
        maskSelector: "div.flex.flex-wrap.items-center.gap-1:has(> span > .icon-rotten)",
        /**
         * The id is **read from the instance's own datagrid**, not hardcoded and not clicked through.
         *
         * Both alternatives were measured and both failed:
         *
         * - A literal id baselines a record that a fresh database does not have (this instance's
         *   records start at 28, because earlier rows were deleted), so the baseline would photograph
         *   a 404 anywhere else.
         * - Clicking the first row does not work at all here. The listing's data grid is built from
         *   `div.table-responsive` and its cells carry no link: the only `leads/view` strings in the
         *   page's HTML belong to the mega-search templates. A click-through locator therefore waited
         *   on a non-existent anchor until the test timeout — measured, six cells at exactly 2.0m each.
         *
         * The datagrid's JSON endpoint is the same one the page itself calls, so reading `records[0].id`
         * from it resolves "the first lead" from whatever the instance holds.
         */
        prepare: async (page: Page) => {
            const origin = new URL(page.url()).origin;

            const grid = await page.request.get(
                `${ origin }/admin/leads?pagination%5Bpage%5D=1&pagination%5Bper_page%5D=10&view_type=table`,
                { headers: { "X-Requested-With": "XMLHttpRequest" } }
            );

            const payload = await grid.json();

            const records = payload.records ?? payload.data ?? [];

            const id = (Array.isArray(records) ? records[0] : records?.data?.[0])?.id;

            if (! id) {
                throw new Error("record-detail: the leads datagrid returned no records, so there is no detail page to photograph.");
            }

            const response = await page.goto(`${ origin }/admin/leads/view/${ id }`, { waitUntil: "domcontentloaded" });

            if (! response || response.status() >= 400) {
                throw new Error(`record-detail: /admin/leads/view/${ id } answered ${ response?.status() } instead of a record.`);
            }
        },
    },
    {
        slug: "modal",
        label: "the mega-search modal (Ctrl/⌘ K), open",
        /**
         * An **element** crop of the panel, not a page capture, and that choice is the stabilisation.
         *
         * As a page this surface measured 1,800-4,200 differing pixels between runs of unchanged
         * code, and the rows appeared to move. They were not moving on their own: the panel is
         * `fixed` at `pt-[10vh]` over the dashboard, and a page capture first grows the viewport to
         * the dashboard's full height, so the panel's position — and the height of its
         * `max-h-[50vh]` results list — became a function of that grown height, which itself wobbles
         * by a few pixels between loads (the dashboard's own residual instability). The blurred
         * backdrop put the dashboard's re-rendering charts in the frame as well, still moving behind
         * the blur when the capture landed. Cropping the panel fixes the viewport height at 900px,
         * so `10vh` and `50vh` are constants, and it photographs the modal itself: the input, the
         * hint, the tabs and their counts, and the results rows. What it no longer gates is the
         * backdrop and the page behind it — the dim and the blur are asserted on computed style by
         * `tests/mega-search-modal.spec.ts`, and the page behind is the `dashboard` surface's own
         * baseline.
         */
        kind: "element",
        selector: MODAL_PANEL,
        path: DASHBOARD_PATH,
        anonymous: false,
        widths: WIDTHS,
        honoursDark: true,
        prepare: async (page: Page) => {
            await page.keyboard.press("Control+k");

            await waitForVisibleFirst(page, "div[class*=\"z-[10004]\"]");

            /**
             * Filled in one act by locator, scoped to the backdrop so it cannot land in the header
             * field that shares the placeholder.
             *
             * `fill` dispatches a single `input` event, so the 500ms debounce collapses to one
             * search generation for the whole term. The settled state is then awaited on the DOM —
             * all six section badges present (a badge renders only once its count has arrived, and
             * `0` counts render too) and at least one result row for the active tab — rather than on
             * a duration. Measured on a seeded instance: settled 780-830ms after the fill at every
             * width, in both modes, with two panel screenshots 1.2s apart byte-identical.
             *
             * The previous prepare typed the term and slept on `networkidle` plus 900ms. That is a
             * guess about when seven search requests have landed, and on a single-threaded server
             * they land serially: the guess could expire mid-population, capturing the empty list
             * in one run and the filled one in the next — the 1,800-4,200 pixel spread that kept
             * these cells skipped. Waiting for the state the screenshot is of removes the guess.
             */
            await page.locator('div[class*="z-[10004]"] input[type="text"]').first().fill(MEGA_SEARCH_TERM);

            await page.waitForFunction(
                () =>
                    document.querySelectorAll("[data-modal-section-count]").length === 6 &&
                    document.querySelectorAll("[data-modal-result]").length > 0,
                undefined,
                { timeout: 15_000 }
            );

            await page.waitForLoadState("networkidle", { timeout: 10_000 }).catch(() => {});
        },
    },
    {
        slug: "drawer",
        label: "the datagrid filter drawer, open",
        kind: "page",
        path: "/admin/leads?view_type=table",
        anonymous: false,
        widths: WIDTHS,
        honoursDark: true,
        prepare: async (page: Page) => {
            await page.locator(FILTER_DRAWER_TOGGLE).first().click();

            await waitForVisibleFirst(page, DRAWER_PANEL);
        },
    },
    {
        slug: "public-web-form",
        label: "the public web form (rendered at /web-forms/forms/{form_id}/form.html)",
        kind: "page",
        path: "/admin/settings/web-forms",
        anonymous: false,
        widths: WIDTHS,
        /**
         * The public form renders through `Webkul/WebForm/src/Resources/views/components/layouts/index.blade.php`,
         * which now server-renders the `dark` class from the `dark_mode` cookie like every other
         * layout (crm-ei8) — the cookie the harness sets on this origin therefore reaches it.
         */
        honoursDark: true,
        /**
         * The public URL contains a per-install random `form_id`, so it cannot be written down here.
         * It is read from the embed modal's `#publicUrl` field on the form's own edit screen — the
         * same value the product shows an administrator to copy — and the page is then loaded from
         * that URL. Both requests go through the authenticated context, but the page that is
         * photographed is the public one: the preview route is behind `web` and `admin_locale` only,
         * with no `user` middleware.
         */
        prepare: async (page: Page) => {
            const listing = await page.request.get(`${ new URL(page.url()).origin }/admin/settings/web-forms`, {
                headers: { "X-Requested-With": "XMLHttpRequest" },
            });

            const listingBody = await listing.text();

            const formId = (listingBody.match(/web-forms\/edit\/(\d+)/) ?? listingBody.match(/"id":\s*(\d+)/))?.[1];

            if (! formId) {
                throw new Error("public-web-form: no web form exists on this instance, so the public form has nothing to render.");
            }

            const edit = await page.request.get(`${ new URL(page.url()).origin }/admin/settings/web-forms/edit/${ formId }`);

            const publicUrl = (await edit.text()).match(/web-forms\/forms\/([^/"'\s<>]+)\/form\.html/)?.[0];

            if (! publicUrl) {
                throw new Error(`public-web-form: the edit screen of web form ${ formId } carries no public URL to load.`);
            }

            /**
             * Resolved against the **origin**, not against the current page.
             *
             * `new URL(publicUrl, page.url())` looks right and is wrong: the page is
             * `/admin/settings/web-forms`, so a relative `web-forms/forms/{id}/form.html` resolves to
             * `/admin/settings/web-forms/forms/{id}/form.html`, which answers 404. The first version
             * of this quiet mistake photographed the 404 page into six `ar-public-web-form-*.png`
             * files — byte-identical to the `error-404` baselines, which is how it was caught.
             */
            const target = new URL(publicUrl.startsWith("/") ? publicUrl : `/${ publicUrl }`, new URL(page.url()).origin);

            const response = await page.goto(target.toString(), { waitUntil: "domcontentloaded" });

            if (! response || response.status() >= 400 || ! page.url().endsWith("/form.html")) {
                throw new Error(
                    `public-web-form: ${ target.toString() } answered ${ response?.status() } and left the page at ${ page.url() }.`
                );
            }
        },
    },
];

/**
 * The baselines' path for one cell, relative to `visual/`.
 *
 * A **flat** stem, `baselines/<locale>-<surface>-<width>-<mode>.png`, and the flatness is not a
 * preference. Playwright sanitises the snapshot name into a file name, turning every `/` into `-`:
 * passing `ar/login/login-1440-light` produced `ar-login-login-1440-light`, so a name cannot carry
 * a directory. `snapshotPathTemplate` cannot help either — its tokens are `{testDir}`,
 * `{testFileName}`, `{arg}` and friends, with no way to inject the surface into the directory. The
 * locale stays in the stem so an `ar` and an `en` baseline can never overwrite each other.
 */
export function baselinePath(surface: VrSurface, width: VrWidth, mode: VrMode): string {
    return `baselines/${ snapshotName(surface, width, mode) }`;
}

/**
 * The name handed to `toHaveScreenshot`.
 *
 * The extension is required: Playwright refuses a name without one once a custom
 * `snapshotPathTemplate` is in play, and it splits the name into `{arg}` and `{ext}` itself, so the
 * template's trailing `{ext}` still produces exactly one `.png`.
 */
export function snapshotName(surface: VrSurface, width: VrWidth, mode: VrMode): string {
    return `${ VR_LOCALE }-${ surface.slug }-${ width }-${ mode }.png`;
}

export type Cell = {
    surface: string;
    label: string;
    width: VrWidth;
    mode: VrMode;
    file: string;

    /** True when the surface is declared but not captured; `skipReason` says why. */
    skipped: boolean;
    skipReason: string | null;
};

/** Every cell the matrix declares, in a stable order. */
export function declaredCells(): Cell[] {
    const cells: Cell[] = [];

    for (const surface of SURFACES) {
        for (const width of surface.widths) {
            for (const mode of MODES) {
                cells.push({
                    surface: surface.slug,
                    label: surface.label,
                    width,
                    mode,
                    file: baselinePath(surface, width, mode),
                    skipped: Boolean(surface.skip),
                    skipReason: surface.skip ?? null,
                });
            }
        }
    }

    return cells;
}
