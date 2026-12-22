import { expect, test } from "../fixtures/AdminFixtures";

import { runSuffix } from "../utils/acl";
import { AdminSeeder } from "../utils/seeding";

/**
 * The rebuilt leads record table (slice 2 of the Twenty-clone reboot, bead crm-2v0t.5.1).
 *
 * Covers the contract the old v-datagrid carried — sort, search, pagination, per-page, the filter
 * panel, column settings persistence, row selection, the export modal — against the new
 * `SijilnaRecordTable` island, plus the Twenty geometry (32 px rows and header, 39 px toolbar,
 * 48 px page header) that the rebuild promises.
 */
test.describe("leads record table (rebuilt datagrid)", () => {
    const table = (adminPage: any) => adminPage.getByTestId("datagrid").first();
    const rows = (adminPage: any) => adminPage.getByTestId("datagrid.row");
    const total = (adminPage: any) => adminPage.getByTestId("datagrid.pagination.total").first();

    const suffix = runSuffix();
    const uniqueTitle = `E2E-${ suffix }-uniquetoken`;

    /**
     * A fresh install holds no leads and the table shows only its empty state, so the spec creates
     * the rows its assertions exercise through the admin form endpoint. Extra rows from a populated
     * database leave every assertion below true.
     */
    test.beforeAll(async ({ browser, baseURL }) => {
        test.setTimeout(180 * 1000);

        const seeder = await AdminSeeder.create(browser, baseURL);

        try {
            for (let index = 1; index <= 20; index++) {
                await seeder.createLead({
                    title: `E2E ${ suffix } Lead ${ String(index).padStart(2, "0") }`,
                    value: index * 100,
                });
            }

            await seeder.createLead({ title: uniqueTitle, value: 5000 });
        } finally {
            await seeder.close();
        }
    });

    async function openTable(adminPage: any) {
        await adminPage.goto("admin/leads?view_type=table");
        await adminPage.evaluate(() => {
            localStorage.removeItem("datagrids");
            localStorage.removeItem("datagrid_column_visibility");
        });
        await adminPage.reload();
        await expect(table(adminPage)).toBeVisible();
        await expect(rows(adminPage).first()).toBeVisible();
    }

    test("renders Twenty geometry and the toolbar controls", async ({ adminPage }) => {
        await openTable(adminPage);

        const geometry = await adminPage.evaluate(() => {
            const rect = (selector: string) => {
                const node = document.querySelector(selector);

                return node ? node.getBoundingClientRect() : null;
            };

            return {
                row: rect('[data-testid="datagrid.row"]')?.height,
                header: rect('[data-testid="datagrid.head"]')?.height,
                toolbar: rect('[data-testid="datagrid.toolbar"]')?.height,
                pageHeader: rect('[data-testid="page-header"]')?.height,
                searchLabel: document.querySelector('[data-testid="datagrid.toolbar.search"]')?.getAttribute("aria-label"),
                chipCount: document.querySelectorAll('[data-testid="datagrid.chip"]').length,
                exportHost: Boolean(document.querySelector('[data-sijilna-island="record-table-export"]')),
                settingClass: Boolean(document.querySelector('[data-testid="datagrid.toolbar.columns"]')),
            };
        });

        expect(Math.round(geometry.row!)).toBe(32);
        expect(Math.round(geometry.header!)).toBe(32);
        expect(Math.round(geometry.toolbar!)).toBe(39);
        expect(Math.round(geometry.pageHeader!)).toBe(48);
        expect(geometry.searchLabel).toBe("Search");
        expect(geometry.exportHost).toBe(true);
        expect(geometry.settingClass).toBe(true);

        const totalText = await total(adminPage).textContent();

        expect(Number(totalText)).toBeGreaterThan(0);
        expect(await rows(adminPage).count()).toBeGreaterThan(0);
    });

    test("sorts columns through the header buttons", async ({ adminPage }) => {
        await openTable(adminPage);

        const header = adminPage.locator('[data-testid="datagrid.head-cell"][aria-sort]').first();

        await expect(header).toHaveAttribute("aria-sort", "none");

        const sortButton = adminPage.getByTestId("datagrid.sort").first();

        await sortButton.click();
        await expect(header).toHaveAttribute("aria-sort", "ascending");

        await sortButton.click();
        await expect(header).toHaveAttribute("aria-sort", "descending");

        await expect(rows(adminPage).first()).toBeVisible();
    });

    test("searches through the toolbar input and clears back", async ({ adminPage }) => {
        await openTable(adminPage);

        const totalBefore = Number(await total(adminPage).textContent());
        const search = adminPage.getByTestId("datagrid.toolbar.search");

        await search.fill(uniqueTitle);
        await search.press("Enter");
        await expect(total(adminPage)).toHaveText("1");
        await expect(rows(adminPage)).toHaveCount(1);
        await expect(rows(adminPage).first()).toContainText(uniqueTitle);

        await search.fill("");
        await search.press("Enter");
        await expect(total(adminPage)).toHaveText(String(totalBefore));
    });

    test("pages forward and changes the per-page option", async ({ adminPage }) => {
        await openTable(adminPage);

        const next = adminPage.getByTestId("datagrid.pagination.next");

        if (await next.isEnabled()) {
            const totalBefore = Number(await total(adminPage).textContent());

            await next.click();
            await expect(rows(adminPage).first()).toBeVisible();
            await expect(adminPage.getByTestId("datagrid.pagination.range")).toContainText("11 - ");

            await adminPage.getByTestId("datagrid.pagination.prev").click();
            await expect(adminPage.getByTestId("datagrid.pagination.range")).toContainText(`1 - `);
            expect(Number(await total(adminPage).textContent())).toBe(totalBefore);
        }

        await adminPage.getByTestId("datagrid.pagination.per-page").click();
        await adminPage.locator('[data-testid="datagrid.pagination.per-page-option"][data-value="20"]').click();
        await expect(rows(adminPage)).toHaveCount(20);
    });

    test("filters through the filter panel, shows a chip and removes it", async ({ adminPage }) => {
        await openTable(adminPage);

        const totalBefore = Number(await total(adminPage).textContent());

        await adminPage.getByTestId("datagrid.toolbar.filter").click();
        const filterPanel = adminPage.getByTestId("datagrid.filters");
        await expect(filterPanel).toBeVisible();

        const firstOption = adminPage.getByTestId("datagrid.filters.option").first();

        await expect(firstOption).toBeVisible();
        await firstOption.click();
        await adminPage.getByTestId("datagrid.filters.apply").click();

        await expect(adminPage.getByTestId("datagrid.filters")).toHaveCount(0);
        await expect(adminPage.getByTestId("datagrid.chip")).toHaveCount(1);
        await expect(adminPage.getByTestId("datagrid.toolbar.filter-count")).toHaveText("1");

        const filteredTotal = Number(await total(adminPage).textContent());

        expect(filteredTotal).toBeLessThanOrEqual(totalBefore);

        await adminPage.getByTestId("datagrid.chip.remove").first().click();
        await expect(adminPage.getByTestId("datagrid.chip")).toHaveCount(0);
        await expect(total(adminPage)).toHaveText(String(totalBefore));
    });

    test("toggles column visibility and persists it across a reload", async ({ adminPage }) => {
        await openTable(adminPage);

        const headersBefore = await adminPage.getByTestId("datagrid.head-label").count();

        await adminPage.getByTestId("datagrid.toolbar.columns").click();
        await expect(adminPage.getByTestId("datagrid.columns.panel")).toBeVisible();

        const checkedItem = adminPage.getByTestId("datagrid.columns.item").filter({ has: adminPage.locator('[role="checkbox"][aria-checked="true"]') }).last();
        const targetIndex = await checkedItem.getAttribute("data-column-index");
        await checkedItem.getByRole("checkbox").click();
        await adminPage.keyboard.press("Escape");
        await expect(adminPage.getByTestId("datagrid.head-label")).toHaveCount(headersBefore - 1);

        await adminPage.reload();
        await expect(rows(adminPage).first()).toBeVisible();
        await expect(adminPage.getByTestId("datagrid.head-label")).toHaveCount(headersBefore - 1);

        await adminPage.getByTestId("datagrid.toolbar.columns").click();
        await adminPage.locator(`[data-testid="datagrid.columns.item"][data-column-index="${ targetIndex }"]`).getByRole("checkbox").click();
        await adminPage.keyboard.press("Escape");
        await expect(adminPage.getByTestId("datagrid.head-label")).toHaveCount(headersBefore);
    });

    test("selects a row and exposes the selection bar and export dialog", async ({ adminPage }) => {
        await openTable(adminPage);

        await rows(adminPage).first().getByTestId("datagrid.row-checkbox").click();

        const selection = adminPage.getByTestId("datagrid.selection-bar");

        await expect(selection).toBeVisible();
        await expect(selection.getByTestId("datagrid.mass-count")).toContainText("1");

        await adminPage.getByTestId("datagrid.export.trigger").click();

        const dialog = adminPage.getByTestId("datagrid.export.modal");

        await expect(dialog).toBeVisible();
        await expect(dialog.getByTestId("datagrid.export.format")).toHaveValue("xls");
        await expect(dialog.getByTestId("datagrid.export.format").locator("option")).toHaveCount(3);

        await adminPage.keyboard.press("Escape");
        await expect(adminPage.getByTestId("datagrid.export.modal")).toHaveCount(0);
    });
});
