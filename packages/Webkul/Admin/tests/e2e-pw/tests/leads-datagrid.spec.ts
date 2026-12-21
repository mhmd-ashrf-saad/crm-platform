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
    const table = (adminPage: any) => adminPage.locator(".t-datagrid").first();
    const rows = (adminPage: any) => adminPage.locator(".t-datagrid__row:not(.t-datagrid__head)");
    const total = (adminPage: any) => adminPage.locator("[data-pagination-total]").first();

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
                row: rect(".t-datagrid__row:not(.t-datagrid__head)")?.height,
                header: rect(".t-datagrid__head")?.height,
                toolbar: rect(".t-datagrid__toolbar")?.height,
                pageHeader: rect(".t-page-header")?.height,
                searchLabel: document.querySelector('input[name="search"]')?.getAttribute("aria-label"),
                chipCount: document.querySelectorAll(".t-chip").length,
                exportHost: Boolean(document.querySelector('[data-sijilna-island="record-table-export"]')),
                settingClass: Boolean(document.querySelector(".t-datagrid .icon-setting")),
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

        const header = adminPage.locator(".t-datagrid__head [role='columnheader'][aria-sort]").first();

        await expect(header).toHaveAttribute("aria-sort", "none");

        const sortButton = adminPage.locator(".t-datagrid__head .t-datagrid__sort").first();

        await sortButton.click();
        await expect(header).toHaveAttribute("aria-sort", "ascending");

        await sortButton.click();
        await expect(header).toHaveAttribute("aria-sort", "descending");

        await expect(rows(adminPage).first()).toBeVisible();
    });

    test("searches through the toolbar input and clears back", async ({ adminPage }) => {
        await openTable(adminPage);

        const totalBefore = Number(await total(adminPage).textContent());
        const search = adminPage.locator('input[name="search"]');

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

        const next = adminPage.locator(".t-pagination__nav button").last();

        if (await next.isEnabled()) {
            const totalBefore = Number(await total(adminPage).textContent());

            await next.click();
            await expect(rows(adminPage).first()).toBeVisible();
            await expect(adminPage.locator(".t-pagination__range")).toContainText("11 - ");

            await adminPage.locator(".t-pagination__nav button").first().click();
            await expect(adminPage.locator(".t-pagination__range")).toContainText(`1 - `);
            expect(Number(await total(adminPage).textContent())).toBe(totalBefore);
        }

        await adminPage.locator(".t-pagination__per-page button").first().click();
        await adminPage.locator(".t-pagination__menu button", { hasText: /^20$/ }).first().click();
        await expect(rows(adminPage)).toHaveCount(20);
    });

    test("filters through the filter panel, shows a chip and removes it", async ({ adminPage }) => {
        await openTable(adminPage);

        const totalBefore = Number(await total(adminPage).textContent());

        await adminPage.locator(".t-datagrid__filter-btn").click();
        await expect(adminPage.locator(".t-modal")).toBeVisible();

        const firstOption = adminPage.locator(".t-modal .t-filter__option").first();

        await expect(firstOption).toBeVisible();
        await firstOption.click();
        await adminPage.locator(".t-modal__footer .t-btn--primary").click();

        await expect(adminPage.locator(".t-modal")).toHaveCount(0);
        await expect(adminPage.locator(".t-chip")).toHaveCount(1);
        await expect(adminPage.locator(".t-datagrid__filter-count")).toHaveText("1");

        const filteredTotal = Number(await total(adminPage).textContent());

        expect(filteredTotal).toBeLessThanOrEqual(totalBefore);

        await adminPage.locator(".t-chip__remove").first().click();
        await expect(adminPage.locator(".t-chip")).toHaveCount(0);
        await expect(total(adminPage)).toHaveText(String(totalBefore));
    });

    test("toggles column visibility and persists it across a reload", async ({ adminPage }) => {
        await openTable(adminPage);

        const headersBefore = await adminPage.locator(".t-datagrid__head .t-datagrid__head-label").count();

        await adminPage.locator(".t-datagrid .icon-setting").click();
        await expect(adminPage.locator(".t-datagrid__column-settings-panel")).toBeVisible();

        const checkedItem = adminPage.locator(".t-datagrid__column-settings-panel .t-datagrid__column-item").filter({ has: adminPage.locator(".t-checkbox--checked") }).last();
        const targetLabel = (await checkedItem.locator(".t-datagrid__column-label").textContent())!.trim();
        await checkedItem.locator(".t-checkbox").click();
        await adminPage.keyboard.press("Escape");
        await expect(adminPage.locator(".t-datagrid__head .t-datagrid__head-label")).toHaveCount(headersBefore - 1);

        await adminPage.reload();
        await expect(rows(adminPage).first()).toBeVisible();
        await expect(adminPage.locator(".t-datagrid__head .t-datagrid__head-label")).toHaveCount(headersBefore - 1);

        await adminPage.locator(".t-datagrid .icon-setting").click();
        await adminPage.locator(".t-datagrid__column-settings-panel .t-datagrid__column-item").filter({ hasText: targetLabel }).first().locator(".t-checkbox").click();
        await adminPage.keyboard.press("Escape");
        await expect(adminPage.locator(".t-datagrid__head .t-datagrid__head-label")).toHaveCount(headersBefore);
    });

    test("selects a row and exposes the selection bar and export dialog", async ({ adminPage }) => {
        await openTable(adminPage);

        await rows(adminPage).first().locator(".t-checkbox").click();

        const selection = adminPage.locator(".t-datagrid__selection-bar");

        await expect(selection).toBeVisible();
        await expect(selection.locator(".t-datagrid__mass-count")).toContainText("1");

        await adminPage.locator(".t-export-trigger").click();

        const dialog = adminPage.locator(".t-modal");

        await expect(dialog).toBeVisible();
        await expect(dialog.locator("select")).toHaveValue("xls");
        await expect(dialog.locator("select option")).toHaveCount(3);

        await adminPage.keyboard.press("Escape");
        await expect(adminPage.locator(".t-modal")).toHaveCount(0);
    });
});
