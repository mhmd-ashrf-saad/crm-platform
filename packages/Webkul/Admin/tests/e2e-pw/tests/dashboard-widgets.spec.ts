import { expect, test } from "../fixtures/AdminFixtures";

import { runSuffix } from "../utils/acl";
import { AdminSeeder } from "../utils/seeding";

/**
 * The dashboard's eight report widgets are Vue islands on the Ui kit's widget card + chart card
 * (slice 5). Each one fetches its own report from `admin.dashboard.stats`, so every case waits for
 * all eight to report ready before asserting.
 */
const allWidgetsReady = (adminPage: any) =>
    adminPage.waitForFunction(
        () =>
            document.querySelectorAll(
                '[data-sijilna-island] .t-widget-root[data-dashboard-ready="true"]'
            ).length === 8,
        { timeout: 20000 }
    );

const widgetHost = (adminPage: any, name: string) =>
    adminPage.locator(`[data-sijilna-island="dashboard-${ name }"]`);

test.describe("dashboard widgets", () => {
    const suffix = runSuffix();
    const seededPerson = `E2E ${ suffix } Person`;
    const seededProduct = `E2E ${ suffix } Product`;

    /**
     * A fresh install has no leads, products or persons, so five of the eight widgets would show
     * their empty state. Seeding one open lead and one won lead carrying a person and a product
     * gives every widget real data; a populated database keeps them non-empty too.
     */
    test.beforeAll(async ({ browser, baseURL }) => {
        test.setTimeout(180 * 1000);

        const seeder = await AdminSeeder.create(browser, baseURL);

        try {
            const product = await seeder.createProduct({ name: seededProduct, price: 400, quantity: 10 });

            await seeder.createLead({
                title: `E2E ${ suffix } Won Lead`,
                stageId: await seeder.stageId("won"),
                value: 2500,
                person: { name: seededPerson, email: `e2e.${ suffix }@example.test` },
                product: { id: product.id, name: product.name, price: 400, quantity: 2 },
            });

            await seeder.createLead({ title: `E2E ${ suffix } Open Lead`, value: 750 });
        } finally {
            await seeder.close();
        }
    });

    test("all eight widgets render with real data", async ({ adminPage }) => {
        await adminPage.goto("admin/dashboard");
        await allWidgetsReady(adminPage);

        const hosts = adminPage.locator('[data-sijilna-island^="dashboard-"]');
        await expect(hosts).toHaveCount(8);

        for (const name of [
            "over-all",
            "revenue-stats",
            "total-leads",
            "top-selling-products",
            "top-persons",
            "open-leads-by-states",
            "revenue-by-sources",
            "revenue-by-types",
        ]) {
            await expect(
                widgetHost(adminPage, name).getByTestId("widget-card").or(widgetHost(adminPage, name).getByTestId("chart-card")).first()
            ).toBeVisible();
        }

        await expect(adminPage.getByTestId("dashboard-card")).toHaveCount(8);
        await expect(adminPage.getByTestId("chart-card.chart.canvas")).toHaveCount(5);
        await expect(adminPage.getByTestId("data-table")).toHaveCount(2);
        await expect(adminPage.getByTestId("chart-card.chart.table")).toHaveCount(5);
        await expect(adminPage.getByTestId("chart-card.empty")).toHaveCount(0);

        for (const name of ["top-persons", "top-selling-products"]) {
            await expect(
                widgetHost(adminPage, name).getByTestId("data-table.row").first(),
                `the ${ name } widget should render seeded rows`
            ).toBeVisible();
        }

        const sizes = await adminPage.evaluate(() =>
            [...document.querySelectorAll('[data-testid="chart-card.chart.canvas"]')].map((canvas: any) => ({
                width: canvas.width,
                height: canvas.height,
                type: canvas.dataset.chartType,
            }))
        );

        for (const size of sizes) {
            expect(size.width, "chart canvas should be laid out").toBeGreaterThan(100);
            expect(size.height).toBeGreaterThan(60);
        }
    });

    test("an empty report shows the kit empty state with its action", async ({ adminPage }) => {
        await adminPage.route("**/admin/dashboard/stats**", async (route: any) => {
            const url = new URL(route.request().url());

            if (url.searchParams.get("type") === "revenue-by-sources") {
                await route.fulfill({
                    status: 200,
                    contentType: "application/json",
                    body: JSON.stringify({ statistics: [], date_range: "" }),
                });

                return;
            }

            await route.continue();
        });

        await adminPage.goto("admin/dashboard");
        await allWidgetsReady(adminPage);

        const empty = widgetHost(adminPage, "revenue-by-sources").getByTestId("chart-card.empty");
        await expect(empty).toBeVisible();
        await expect(empty.getByTestId("chart-card.empty.title")).toHaveText("No Data Available");
        await expect(empty.getByTestId("chart-card.empty.description")).toBeVisible();
        await expect(empty.getByTestId("chart-card.empty.actions").getByRole("link")).toHaveAttribute(
            "href",
            /\/admin\/leads/
        );
    });

    test("toggling the theme re-themes the charts without a reload", async ({ adminPage }) => {
        await adminPage.goto("admin/dashboard");
        await allWidgetsReady(adminPage);

        const chartColors = () =>
            adminPage.evaluate(() => {
                const canvas = document.querySelector('[data-testid="chart-card.chart.canvas"]') as HTMLCanvasElement | null;
                const chart = canvas ? (window as any).Chart?.getChart(canvas) : null;

                return chart
                    ? {
                          color: chart.options.color,
                          grid: chart.options.scales?.x?.grid?.color,
                      }
                    : null;
            });

        const before = await chartColors();
        expect(before).not.toBeNull();

        await adminPage.getByTestId("theme-toggle").click();

        await expect(adminPage.locator("html")).toHaveClass(/dark/);

        await expect
            .poll(async () => (await chartColors())?.color, {
                message: "the chart should re-resolve its text token for the dark theme",
            })
            .not.toBe(before!.color);

        const after = await chartColors();
        expect(after!.grid).not.toBe(before!.grid);
    });

    test("collapses to a single column on a phone with no document overflow", async ({ adminPage }) => {
        await adminPage.setViewportSize({ width: 360, height: 800 });
        await adminPage.goto("admin/dashboard");
        await allWidgetsReady(adminPage);

        const layout = await adminPage.evaluate(() => {
            const el = document.querySelector(".t-page-layout") as HTMLElement;
            const style = getComputedStyle(el);

            return {
                columns: style.gridTemplateColumns.split(" ").length,
                overflow: document.documentElement.scrollWidth - window.innerWidth,
                headerHeight: document.querySelector(".t-page-header")?.clientHeight,
            };
        });

        expect(layout.columns).toBe(1);
        expect(layout.overflow).toBeLessThanOrEqual(0);
        expect(layout.headerHeight).toBeLessThanOrEqual(56);
    });
});
