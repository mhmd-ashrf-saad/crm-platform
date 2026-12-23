import { expect, test } from "../fixtures/AdminFixtures";

/**
 * The dashboard's date filter is a single range control rather than a pair of start/end inputs.
 *
 * The pair made the common case — "last 30 days", "this month" — a manual job of picking two dates
 * and knowing today's, and neither input showed the range as a whole. The control now carries the
 * range on its face and opens a panel with the usual periods beside a two-month calendar.
 *
 * Every label and every rendered date below is asserted against the interface locale the app
 * actually served, not against English. The shipped default is Arabic (`APP_LOCALE=ar` in
 * `.env.example`), so `Oct 5, 2026` and `Today` are not what this screen says any more: the presets
 * read `اليوم` and friends, and a date renders as `1 أكتوبر 2026` — day first, no comma. Reading
 * the locale from `<html lang>` rather than pinning Arabic is deliberate: the same spec then holds
 * if the deployment is switched to English, instead of trading one hardcoded language for another.
 */

/**
 * The presets, as the interface renders them.
 *
 * Taken from `Resources/lang/{ar,en}/app.php` under `dashboard.index.date-presets` rather than read
 * back out of the panel: reading a label from the control and then asserting the control shows it
 * proves nothing at all. Arabic is listed first because it is the shipped default.
 */
const PRESET_LABELS = {
    ar: {
        today: "اليوم",
        yesterday: "أمس",
        last30Days: "آخر 30 يومًا",
        thisMonth: "هذا الشهر",
        lastMonth: "الشهر الماضي",
        thisYear: "هذه السنة",
    },
    en: {
        today: "Today",
        yesterday: "Yesterday",
        last30Days: "Last 30 Days",
        thisMonth: "This Month",
        lastMonth: "Last Month",
        thisYear: "This Year",
    },
} as const;

type UiLocale = keyof typeof PRESET_LABELS;

// Space, U+2013 EN DASH, space — the separator `label()` in `components/flat-picker/date-range.blade.php` builds.
const RANGE_SEPARATOR = " – ";

const escapeRegex = (value: string) =>
    value.replace(/[.*+?^${}()|[\]\\]/g, "\\$&");

/**
 * The interface locale the app served, normalised the way the product normalises it.
 *
 * `pt_BR` and `zh_CN` ship with an underscore, which is not a BCP-47 subtag separator and makes the
 * `Intl` constructor throw; an empty or missing `lang` would leave the tag malformed too.
 */
const appLocale = (adminPage: any): Promise<string> =>
    adminPage.evaluate(() =>
        (document.documentElement.lang || "en").replace(/_/g, "-")
    );

/**
 * Pick the label set for the served locale.
 *
 * An unknown locale throws instead of quietly indexing `undefined`: a deployment in a third
 * language should fail with a message that names the missing label set, not with a `TypeError`
 * from inside an assertion several lines later.
 */
const labelsFor = (locale: string): (typeof PRESET_LABELS)[UiLocale] => {
    if (locale in PRESET_LABELS) {
        return PRESET_LABELS[locale as UiLocale];
    }

    throw new Error(
        `this spec carries preset labels for ${ Object.keys(PRESET_LABELS).join(", ") } only, but the app served "${locale}"`
    );
};

/**
 * A date rendered the way the control renders it.
 *
 * Mirrors `displayDate()` in `components/flat-picker/date-range.blade.php`: the app locale with
 * `-u-nu-latn` appended, which keeps the *language* — so Arabic month names stay Arabic — and pins
 * the numbering system to Western digits, which is this product's numeral rule. The formatting
 * happens inside the page so the browser's own ICU data produces the expectation; formatting it in
 * Node instead would compare two different ICU builds and fail on a difference that is not a
 * product defect.
 *
 * `toLocaleDateString(undefined, …)`, which this spec used to build its expectation with, followed
 * the *browser's* locale instead of the app's — on an Arabic screen it produced English months for
 * a control showing Arabic ones, so the assertion could not pass.
 */
const formatDate = (
    adminPage: any,
    date: { year: number; month: number; day: number }
): Promise<string> =>
    adminPage.evaluate(({ year, month, day }: any) => {
        const locale = (document.documentElement.lang || "en").replace(/_/g, "-");

        return new Intl.DateTimeFormat(`${ locale }-u-nu-latn`, {
            year: "numeric",
            month: "short",
            day: "numeric",
        }).format(new Date(year, month, day));
    }, date);

const formatRange = async (
    adminPage: any,
    start: { year: number; month: number; day: number },
    end: { year: number; month: number; day: number }
): Promise<string> =>
    `${ await formatDate(adminPage, start) }${ RANGE_SEPARATOR }${ await formatDate(adminPage, end) }`;

/**
 * The structure of a formatted date in this locale, with the digits and the words relaxed.
 *
 * Derived from a real formatted date rather than written down, because the shape is language
 * dependent: English is `Oct 5, 2026`, Arabic is `5 أكتوبر 2026`. The month word is relaxed along
 * with the digits because the date being checked is not the date the sample came from — the default
 * range starts a month back, so its month name differs by design.
 *
 * What survives is the claim the assertion is actually making: the value has the structure of a
 * rendered date — grouped numbers around a word, in this locale — rather than a raw `Y-m-d` or a
 * stray fragment.
 *
 * The words are substituted before the digits deliberately: the replacement for a digit run is
 * `\d+`, which contains a letter, so running the letter pass second would rewrite its own output
 * into `\p{L}++` and throw "Incomplete quantifier".
 */
const dateShape = (sample: string) =>
    new RegExp(
        `^${ escapeRegex(sample).replace(/\p{L}+/gu, "\\p{L}+").replace(/\d+/g, "\\d+") }$`,
        "u"
    );

// The zone the app renders its dates in, published as `<meta name="app-timezone">` — read, not assumed.
const appTimezone = (adminPage: any): Promise<string | undefined> =>
    adminPage.evaluate(
        () =>
            document
                .querySelector('meta[name="app-timezone"]')
                ?.getAttribute("content") || undefined
    );

// Today as the app counts it: the default range ends at `now()` in `config('app.timezone')`, so a
// runner clock on the other side of midnight disagreed with it on CI (22:09 UTC read Dec 2 in Cairo).
const todayParts = async (adminPage: any) => {
    const iso = await adminPage.evaluate((timeZone?: string) => {
        const parts = new Intl.DateTimeFormat("en-CA", {
            timeZone,
            year: "numeric",
            month: "2-digit",
            day: "2-digit",
        }).formatToParts(new Date());

        const part = (type: string) =>
            parts.find((candidate: any) => candidate.type === type)?.value;

        return `${ part("year") }-${ part("month") }-${ part("day") }`;
    }, await appTimezone(adminPage));

    const [year, month, day] = iso.split("-").map(Number);

    return { year, month: month - 1, day };
};

/**
 * Every dashboard report fetches its figures from this one route, whatever card it feeds.
 */
const STATS_URL = "/admin/dashboard/stats";

/**
 * The dashboard's own report fetches, watched so a case can wait for them to finish.
 *
 * Every dashboard card fetches once from its own `mounted()` as the eight islands mount:
 * `over-all`, `revenue-stats`, `revenue-by-sources`, `revenue-by-types`, `total-leads`,
 * `top-persons`, `top-selling-products` and `open-leads-by-states`. Each request carries the window
 * the server embedded in its island config — the pinned `?start=&end=` or the default period.
 *
 * What they are not is ordered. They land whenever the network delivers them, so a case that
 * attaches a `request` listener and then asserts on *everything* it collected can collect one of
 * them and fail on a request that was never a response to a click. That is what reddened shard 1,
 * with `http://127.0.0.1:8000/admin/dashboard/stats?type=revenue-stats` as the received URL.
 *
 * The listeners are attached before the navigation that mounts the dashboard, because a request
 * already in flight when a listener is attached never reaches it — and then "nothing is in flight"
 * would be a claim about a set the offending request was never in.
 *
 * The set is emptied when a navigation commits. Without that, the requests belonging to the page the
 * navigation replaced stay in it: a request aborted by a navigation does not reliably report
 * `requestfinished` or `requestfailed`, so it would sit there looking like a fetch that never comes
 * back, and `drain()` would wait out its whole budget on requests from a document that is gone.
 */
const watchDashboardStats = (adminPage: any) => {
    const inFlight = new Set<any>();

    adminPage.on("request", (request: any) => {
        if (request.url().includes(STATS_URL)) {
            inFlight.add(request);
        }
    });

    const settled = (request: any) => inFlight.delete(request);

    adminPage.on("requestfinished", settled);
    adminPage.on("requestfailed", settled);

    /**
     * A new document's own scripts cannot have run yet when its navigation commits, so everything
     * in the set at this point belongs to the document that was just replaced.
     */
    adminPage.on("framenavigated", (frame: any) => {
        if (frame === adminPage.mainFrame()) {
            inFlight.clear();
        }
    });

    return {
        /**
         * Resolve once the dashboard has mounted and every fetch that mount issued is answered.
         *
         * `#app.__vue_app__` is Vue's own marker, and `app.mount()` assigns it after the child
         * components' `mounted()` hooks have run — so when it appears, the last of the eight
         * fetches has already been sent. Measured on this instance: the eight are issued inside a
         * 1 ms window, 22 ms before the marker appears, and all of them are answered within 500 ms.
         * Waiting for the requests to drain without waiting for the marker would resolve in the
         * window between the document loading and Vue mounting it, which is the same race in a
         * different disguise.
         */
        drain: async () => {
            await adminPage.waitForFunction(() => {
                const appMounted = Boolean((document.querySelector("#app") as any)?.__vue_app__);

                const ready = document.querySelectorAll(
                    '[data-sijilna-island] .t-widget-root[data-dashboard-ready="true"]'
                ).length;

                return appMounted && ready === 8;
            });

            await expect
                .poll(() => inFlight.size, {
                    message:
                        "the dashboard's own mount-time report fetches should finish before a case starts",
                })
                .toBe(0);
        },
    };
};

test.describe("dashboard date range filter", () => {
    const control = (adminPage: any) =>
        adminPage.getByTestId("date-range.control").first();

    const preset = (adminPage: any, label: string) =>
        adminPage.getByRole("button", { name: label, exact: true }).first();

    test.beforeEach(async ({ adminPage }) => {
        /**
         * Watched from before the navigation, then waited out. The dashboard issues its own mount
         * report fetches, and a case must not have to tell those apart from the ones its own clicks
         * cause: `watchDashboardStats` records why they exist, and why leaving one in flight is a
         * race rather than a product fault.
         */
        const mountFetches = watchDashboardStats(adminPage);

        await adminPage.goto("admin/dashboard");

        await mountFetches.drain();
    });

    test("the control shows the range it currently holds", async ({ adminPage }) => {
        await expect(control(adminPage)).toBeVisible();

        const today = await todayParts(adminPage);

        const todayLabel = await formatDate(adminPage, today);

        const label = (await control(adminPage).textContent()) ?? "";

        /**
         * Both ends on one control, which is what the pair of inputs could not show.
         */
        const parts = label.split("–").map((part: string) => part.trim());

        expect(parts, `the control should carry one range, got "${ label }"`).toHaveLength(2);

        /**
         * The default range ends today (`AbstractReporting::setEndDate()`), so the right end is a
         * date the spec can name, and the assertion does not have to guess what the left one is.
         */
        expect(parts[1], "the default range should end today").toBe(todayLabel);

        /**
         * The start is a month back, and PHP's month overflow makes that awkward to name — the
         * comment on "choosing a preset updates the range" below records why. So it is checked for
         * shape instead: it has to have the structure of a date the app's own formatter produced,
         * which is what proves a formatter ran over it rather than a raw `Y-m-d` slipping through.
         */
        expect(
            parts[0],
            `the left end should be a date in the app locale, said "${ parts[0] }"`
        ).toMatch(dateShape(todayLabel));
    });

    test("opening the control reveals the presets and a two-month calendar", async ({
        adminPage,
    }) => {
        const labels = labelsFor(await appLocale(adminPage));

        await control(adminPage).click();

        for (const label of [
            labels.today,
            labels.yesterday,
            labels.last30Days,
            labels.thisMonth,
            labels.thisYear,
        ]) {
            await expect(
                preset(adminPage, label),
                `the ${ label } preset should be offered`
            ).toBeVisible();
        }

        /**
         * Two months are shown so a range crossing a month boundary is picked in one go.
         */
        await expect(adminPage.locator(".flatpickr-month")).toHaveCount(2);
    });

    /**
     * "Last Month" rather than "This Month", and the expectation is the range itself rather than
     * "different from whatever was there".
     *
     * `This Month` can be the range the dashboard already shows, and on some days it is: the
     * default start is `now()->subMonth()` (`AbstractReporting::getDefaultStartDate()`), and PHP
     * overflows a month subtraction that lands on a day the target month does not have --
     * 2026-10-31 minus one month is `2026-10-01`, not `2026-09-30` -- so on the 31st of a month
     * that follows a 30-day one the dashboard opens on exactly this month's range. Choosing the
     * preset then correctly changes nothing, and the old "must not equal the previous label"
     * assertion failed on a control that was working. That is what reddened CI on 2026-10-31.
     *
     * `Last Month` cannot coincide with the default: the default end is always today
     * (`AbstractReporting::setEndDate()`) and this preset always ends on the last day of the
     * previous month. Its range also does not depend on today's day number, so the expectation
     * holds on every date, and comparing against that exact range is a stronger claim than
     * "something changed": the control has to report the preset, not merely a different string.
     */
    test("choosing a preset updates the range", async ({ adminPage }) => {
        const labels = labelsFor(await appLocale(adminPage));

        const before = await control(adminPage).textContent();

        await control(adminPage).click();

        await preset(adminPage, labels.lastMonth).click();

        /**
         * Built in the page, with the formatter the control itself uses: the range is the app's
         * month, rendered in the app's locale with Latin digits. Day `0` of a month is the last day
         * of the month before it, which is the same thing the preset's `case 'last-month'` does.
         */
        const today = await todayParts(adminPage);

        const startParts = { year: today.year, month: today.month - 1, day: 1 };

        const endParts = { year: today.year, month: today.month, day: 0 };

        const expected = await formatRange(adminPage, startParts, endParts);

        const beforeText = before ?? "";

        expect(beforeText, "the preset has to move the range, or nothing is proved").not.toBe(
            expected
        );

        await expect
            .poll(() => control(adminPage).textContent(), {
                message: "the control should report the preset's range",
            })
            .toBe(expected);

        /**
         * "Last Month" runs from the first of the previous month to its last day, so the start
         * must be the 1st — asserted through the locale's own rendering of the 1st, because the
         * English-shaped `/\w+ 1, \d{4}/` this used to use matches nothing on an Arabic screen.
         */
        const startLabel = await formatDate(adminPage, startParts);

        await expect(control(adminPage)).toHaveText(
            new RegExp(`^${ escapeRegex(startLabel) }\\s*–`)
        );
    });

    test("the selected preset is marked in the list", async ({ adminPage }) => {
        const labels = labelsFor(await appLocale(adminPage));

        await control(adminPage).click();

        await preset(adminPage, labels.thisMonth).click();

        await control(adminPage).click();

        await expect(
            preset(adminPage, labels.thisMonth),
            "the active period should be distinguishable from the rest"
        ).toHaveClass(/t-date-range__preset--active/);
    });

    test("the panel closes when clicking away", async ({ adminPage }) => {
        const labels = labelsFor(await appLocale(adminPage));

        await control(adminPage).click();

        await expect(preset(adminPage, labels.today)).toBeVisible();

        await adminPage.mouse.click(5, 400);

        await expect(preset(adminPage, labels.today)).toBeHidden();
    });

    /**
     * The reports redraw from the `reporting-filter-updated` event, so a range change has to reach
     * them — a control that only updated its own label would look right and show stale figures.
     */
    test("changing the range reloads the reports", async ({ adminPage }) => {
        const labels = labelsFor(await appLocale(adminPage));

        const requests: string[] = [];

        adminPage.on("request", (request: any) => {
            if (request.url().includes(STATS_URL)) {
                requests.push(request.url());
            }
        });

        await control(adminPage).click();

        await preset(adminPage, labels.last30Days).click();

        await expect
            .poll(() => requests.length, {
                message: "the reports should refetch for the new range",
            })
            .toBeGreaterThan(0);
    });

    /**
     * A range picked by hand on the calendar must reach the reports, not just the control's label.
     *
     * The component did not declare `change` as its own event, so Vue also let the calendar input's
     * native DOM `change` fall through to the same listener. That event arrived last and carried no
     * range, overwriting both dates with `undefined`: the request went out with no `start` or `end`
     * and every report silently fell back to its default period, showing current figures for a
     * range the user had picked in the past.
     */
    test("a hand-picked range reaches the reports", async ({ adminPage }) => {
        const requests: string[] = [];

        /**
         * This listener is attached after `beforeEach` has waited the dashboard's own mount-time
         * fetches out, so everything collected below is a response to the two clicks and the strict
         * "every request carries both ends" assertion below is honest.
         *
         * Do not move the collection earlier without that wait. Each card fetches once as it mounts
         * — now carrying the server-resolved default window embedded in its island config — and
         * one of those arriving late was exactly what failed here: the received URL was
         * `.../admin/dashboard/stats?type=revenue-stats`, a request no click caused. Filtering the
         * assertion down to "at least one request has a range" would hide the race instead of
         * removing it, and would stop detecting the defect this case exists for — a picked range
         * arriving with `start`/`end` overwritten by `undefined`.
         */
        adminPage.on("request", (request: any) => {
            if (request.url().includes(STATS_URL)) {
                requests.push(request.url());
            }
        });

        await control(adminPage).click();

        // The calendar opens on today's month, where days after today are disabled; step back for a full month of past days.
        await adminPage.locator(".flatpickr-prev-month").first().click();

        const days = adminPage.locator(".flatpickr-days").first();
        const selectable = '.flatpickr-day:not(.prevMonthDay):not(.nextMonthDay):not(.flatpickr-disabled)';

        await days.locator(selectable).nth(3).click();
        await days.locator(selectable).nth(8).click();

        await expect
            .poll(() => requests.length, { message: "the reports should refetch" })
            .toBeGreaterThan(0);

        /**
         * The query string carries `Y-m-d` on both ends — `toIsoDate()` in the component — which is
         * a wire format and stays machine-readable whatever the interface language is.
         */
        for (const url of requests) {
            expect(url, "every report must receive the picked range").toMatch(
                /start=\d{4}-\d{2}-\d{2}/
            );
            expect(url).toMatch(/end=\d{4}-\d{2}-\d{2}/);
        }
    });

    test("the calendar opens on the end date's month", async ({ adminPage }) => {
        await control(adminPage).click();

        const firstMonth = adminPage
            .locator(".flatpickr-days")
            .first()
            .locator(".dayContainer")
            .first();

        await expect(
            firstMonth.locator(".flatpickr-day.today"),
            "the calendar should open on today's month, the month of the range's end date"
        ).toBeAttached();
    });

    /**
     * The dashboard reports on what has already happened, and the server clamps a future end date
     * back to today. Offering future days therefore produced a range whose end preceded its start,
     * which the reports labelled "29 Nov - 14 Oct".
     */
    test("future dates cannot be picked", async ({ adminPage }) => {
        await control(adminPage).click();

        const disabled = adminPage.locator(".flatpickr-day.flatpickr-disabled");

        await expect(
            disabled.first(),
            "days after today should not be selectable"
        ).toBeAttached();
    });

    /**
     * `date_range` on the stats payload is the *server's* rendering, not the control's:
     * `Dashboard::getDateRange()` builds it with Carbon `format('d M')`, and PHP's `date()`
     * abbreviations are English regardless of `APP_LOCALE`. So the payload reads `29 Nov - 30 Nov`
     * on an Arabic screen as well, and splitting on the ASCII separator here is not a
     * locale-dependence — it is the one place this spec still depends on English, and it would need
     * revisiting only if the server moved to `translatedFormat()`.
     */
    test("a range sent entirely in the future is reported in order", async ({ adminPage }) => {
        await adminPage.goto("admin/dashboard");

        const body = await adminPage.evaluate(async () => {
            const response = await fetch(
                "/admin/dashboard/stats?type=total-leads&start=2099-11-29&end=2099-11-30",
                { headers: { "X-Requested-With": "XMLHttpRequest" } }
            );

            return await response.json();
        });

        const [start, end] = body.date_range.split(" - ");

        expect(
            new Date(`${start} 2099`) <= new Date(`${end} 2099`) || start === end,
            `the range should not be inverted, got "${ body.date_range }"`
        ).toBeTruthy();
    });

    test("the export link carries the selected range", async ({ adminPage }) => {
        const locale = await appLocale(adminPage);

        const labels = labelsFor(locale);

        await control(adminPage).click();

        await preset(adminPage, labels.thisMonth).click();

        const href = await adminPage
            .getByTestId("dashboard.export")
            .first()
            .getAttribute("href");

        expect(href, "the export should use the range on screen").toMatch(/start=\d{4}-\d{2}-\d{2}/);
        expect(href).toMatch(/end=\d{4}-\d{2}-\d{2}/);
    });
});
