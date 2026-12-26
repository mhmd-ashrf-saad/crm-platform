import type { Locator, Page } from "@playwright/test";

import { expect, test } from "../fixtures/AdminFixtures";
import { waitForAllIslands, waitForIsland } from "../utils/islands";
import { AdminSeeder } from "../utils/seeding";

type Finished = {
    ended: true;
    tag: string;
};

type Stop = {
    ended: false;
    tag: string;
    testid: string | null;
    id: string | null;
    type: string | null;
    role: string | null;
    ariaLabel: string | null;
    ariaControls: string | null;
    ariaExpanded: string | null;
    ariaHaspopup: string | null;
    accessibleName: string;
    text: string;
    href: string | null;
    side: "side" | "main" | "page";
    column: number | null;
    inMain: boolean;
    inDialog: boolean;
    inActivityPanel: string | null;
    dir: string;
    top: number;
    cx: number;
    width: number;
    height: number;
    focusVisible: boolean;
    outlineStyle: string;
    outlineWidth: string;
    boxShadow: string;
    sort: string | null;
    isDark: boolean;
};

type Active = Stop | Finished;

function asStop(active: Active): Stop {
    if (active.ended) {
        throw new Error(`Expected a focused element, got <${ active.tag }>`);
    }

    return active;
}

async function snapshot(page: Page): Promise<Active> {
    return page.evaluate(() => {
        const el = document.activeElement as HTMLElement | null;

        if (! el || el === document.body || el === document.documentElement) {
            return { ended: true as const, tag: el?.tagName ?? "NONE" };
        }

        const layoutPosition = (node: Element) => {
            const rect = node.getBoundingClientRect();
            let scrollLeft = 0;
            let scrollTop = 0;

            for (let parent = node.parentElement; parent && parent !== document.body; parent = parent.parentElement) {
                if (parent.scrollWidth > parent.clientWidth + 1) {
                    scrollLeft += parent.scrollLeft;
                }

                if (parent.scrollHeight > parent.clientHeight + 1) {
                    scrollTop += parent.scrollTop;
                }
            }

            return {
                left: rect.left + window.scrollX + scrollLeft,
                top: rect.top + window.scrollY + scrollTop,
                width: rect.width,
                height: rect.height,
            };
        };

        const position = layoutPosition(el);
        const styles = getComputedStyle(el);
        const column = el.closest('[data-testid="record-board.column"]') as HTMLElement | null;
        const columnRect = column ? layoutPosition(column) : null;
        const main = document.getElementById("main-content");
        const dialog = el.closest('[role="dialog"], [role="alertdialog"]') as HTMLElement | null;
        const activityPanel = el.closest("[data-activity-panel]") as HTMLElement | null;
        const columnHeader = el.closest('[role="columnheader"]') as HTMLElement | null;
        const ariaLabel = el.getAttribute("aria-label");
        const labelledBy = el.getAttribute("aria-labelledby");
        const labelledText = labelledBy
            ? labelledBy.split(/\s+/).map((id) => document.getElementById(id)?.textContent ?? "").join(" ").trim()
            : "";
        const title = el.getAttribute("title");
        const alt = el.getAttribute("alt")
            ?? el.querySelector("img")?.getAttribute("alt")
            ?? "";
        const labelText = "labels" in el && el.labels
            ? Array.from((el as HTMLInputElement).labels ?? []).map((label) => label.textContent ?? "").join(" ").trim()
            : "";
        const placeholder = el.getAttribute("placeholder") ?? "";
        const text = (el.innerText || el.textContent || "").trim().replace(/\s+/g, " ").slice(0, 120);
        const accessibleName = (
            ariaLabel
            || labelledText
            || title
            || alt
            || labelText
            || text
            || placeholder
        ).trim();

        let side: "side" | "main" | "page" = "page";

        if (el.closest('[data-testid="record-show.side"]')) {
            side = "side";
        } else if (el.closest('[data-testid="record-show.main"]')) {
            side = "main";
        }

        return {
            ended: false as const,
            tag: el.tagName,
            testid: el.getAttribute("data-testid"),
            id: el.id || null,
            type: el.getAttribute("type"),
            role: el.getAttribute("role"),
            ariaLabel,
            ariaControls: el.getAttribute("aria-controls"),
            ariaExpanded: el.getAttribute("aria-expanded"),
            ariaHaspopup: el.getAttribute("aria-haspopup"),
            accessibleName,
            text,
            href: el.getAttribute("href"),
            side,
            column: columnRect ? columnRect.left + columnRect.width / 2 : null,
            inMain: !! main?.contains(el),
            inDialog: !! dialog,
            inActivityPanel: activityPanel?.getAttribute("data-activity-panel") ?? null,
            dir: document.documentElement.getAttribute("dir") || "ltr",
            top: position.top,
            cx: position.left + position.width / 2,
            width: position.width,
            height: position.height,
            focusVisible: el.matches(":focus-visible"),
            outlineStyle: styles.outlineStyle,
            outlineWidth: styles.outlineWidth,
            boxShadow: styles.boxShadow,
            sort: columnHeader?.getAttribute("aria-sort") ?? null,
            isDark: document.documentElement.classList.contains("dark"),
        };
    }) as Promise<Active>;
}

async function openAdmin(page: Page, path: string): Promise<void> {
    await page.goto(path);
    await expect(page.getByTestId("theme-toggle")).toBeVisible();
}

async function direction(page: Page): Promise<string> {
    return page.evaluate(() => document.documentElement.getAttribute("dir") || "ltr");
}

async function isDark(page: Page): Promise<boolean> {
    return page.evaluate(() => document.documentElement.classList.contains("dark"));
}

function expectVisibleRing(stop: Stop): void {
    expect(stop.focusVisible, `focus-visible on <${ stop.tag }> ${ stop.accessibleName }`).toBe(true);
    expect(stop.outlineStyle, `outline-style on <${ stop.tag }> ${ stop.accessibleName }`).not.toBe("none");
    expect(parseFloat(stop.outlineWidth), `outline-width on <${ stop.tag }> ${ stop.accessibleName }`).toBeGreaterThanOrEqual(2);
}

async function startInMain(page: Page): Promise<Stop> {
    await page.keyboard.press("Tab");

    const skip = asStop(await snapshot(page));

    expect(skip.href).toBe("#main-content");
    expectVisibleRing(skip);

    await page.keyboard.press("Enter");
    await expect.poll(() => page.evaluate(() => document.activeElement?.id ?? "")).toBe("main-content");

    return skip;
}

async function tabUntil(page: Page, predicate: (stop: Stop) => boolean, max = 80): Promise<Stop> {
    for (let index = 0; index < max; index++) {
        await page.keyboard.press("Tab");

        const stop = await snapshot(page);

        if (! stop.ended && predicate(stop)) {
            return stop;
        }
    }

    throw new Error(`No matching Tab stop after ${ max } presses`);
}

async function shiftTabUntil(page: Page, predicate: (stop: Stop) => boolean, max = 40): Promise<Stop> {
    for (let index = 0; index < max; index++) {
        await page.keyboard.press("Shift+Tab");

        const stop = await snapshot(page);

        if (! stop.ended && predicate(stop)) {
            return stop;
        }
    }

    throw new Error(`No matching Shift+Tab stop after ${ max } presses`);
}

async function collectMainStops(page: Page, max = 80): Promise<Stop[]> {
    const stops: Stop[] = [];

    for (let index = 0; index < max; index++) {
        await page.keyboard.press("Tab");

        const stop = await snapshot(page);

        if (stop.ended || ! stop.inMain) {
            break;
        }

        stops.push(stop);
    }

    return stops;
}

function describeStop(stop: Stop): string {
    return `<${ stop.tag }> ${ stop.testid ?? stop.id ?? stop.role ?? "" } "${ stop.accessibleName.slice(0, 30) }"`;
}

function assertReadingOrder(stops: Stop[], dir: string, label: string): void {
    const issues: string[] = [];

    for (let index = 1; index < stops.length; index++) {
        const previous = stops[index - 1];
        const next = stops[index];
        const deltaTop = next.top - previous.top;

        if (deltaTop < -18) {
            issues.push(
                `vertical jump up at ${ index }: ${ describeStop(previous) } top=${ previous.top.toFixed(1) } -> ${ describeStop(next) } top=${ next.top.toFixed(1) }`
            );

            continue;
        }

        if (Math.abs(deltaTop) <= 18) {
            if (dir === "rtl" && next.cx > previous.cx + 0.5) {
                issues.push(
                    `same-row run moves right in RTL at ${ index }: ${ describeStop(previous) } cx=${ previous.cx.toFixed(1) } -> ${ describeStop(next) } cx=${ next.cx.toFixed(1) }`
                );
            }

            if (dir !== "rtl" && next.cx < previous.cx - 0.5) {
                issues.push(
                    `same-row run moves left in LTR at ${ index }: ${ describeStop(previous) } cx=${ previous.cx.toFixed(1) } -> ${ describeStop(next) } cx=${ next.cx.toFixed(1) }`
                );
            }
        }
    }

    expect(issues, `${ label } tab order:\n${ issues.join("\n") }`).toEqual([]);
}

async function hasOpenModal(page: Page): Promise<boolean> {
    return page.evaluate(() => {
        return [...document.querySelectorAll('[role="dialog"][aria-modal="true"]')].some((el) => {
            const rect = el.getBoundingClientRect();
            const styles = getComputedStyle(el);

            return rect.width > 0 && rect.height > 0 && styles.display !== "none" && styles.visibility !== "hidden";
        });
    });
}

async function confirmIsVisible(page: Page): Promise<boolean> {
    return page.evaluate(() => {
        return [...document.querySelectorAll("div")].some((el) => {
            const styles = getComputedStyle(el);

            if (styles.position !== "fixed" || styles.zIndex !== "10004" || styles.display === "none" || styles.visibility === "hidden") {
                return false;
            }

            const rect = el.getBoundingClientRect();

            return rect.width > 0 && rect.height > 0;
        });
    });
}

async function waitForVisibleCardAction(page: Page): Promise<void> {
    await expect.poll(() => page.evaluate(() => {
        return [...document.querySelectorAll('a[role="button"]')].some((el) => {
            const rect = el.getBoundingClientRect();

            return rect.width > 0 && rect.height > 0;
        });
    })).toBe(true);
}

async function waitForGridRows(page: Page): Promise<void> {
    await expect(page.getByRole("grid")).toBeVisible();
    await expect.poll(() => page.getByRole("row").count()).toBeGreaterThan(1);
}

async function waitForLeadView(page: Page): Promise<void> {
    await expect(page.locator('[aria-controls="lead-tags-popover"]')).toBeVisible();
}

async function waitForProductView(page: Page): Promise<void> {
    await expect(page.getByRole("tab").first()).toBeVisible();
}

async function waitForDashboardReady(page: Page): Promise<void> {
    await waitForAllIslands(page);

    // Mount precedes the widgets' own stats fetch; the sweep needs the loaded controls, not the skeleton.
    await expect.poll(() => page.evaluate(() => {
        const widgets = [...document.querySelectorAll("[data-dashboard-ready]")];

        return widgets.length > 0
            && widgets.every((widget) => widget.getAttribute("data-dashboard-ready") === "true");
    })).toBe(true);
}

async function waitForKanbanBoard(page: Page): Promise<void> {
    await waitForIsland(page, "record-board");
    await expect(page.getByTestId("record-board")).toBeVisible();
}

async function resetKeyboardStart(page: Page): Promise<void> {
    await page.evaluate(() => {
        (document.activeElement as HTMLElement | null)?.blur();

        // Blurring keeps Chromium's focus starting point on the old element; focusing the body resets it to the top.
        document.body.setAttribute("tabindex", "-1");
        document.body.focus();
        document.body.removeAttribute("tabindex");
    });
}

function inventoryPanelVisible(page: Page): Promise<boolean> {
    return page.evaluate(() => {
        const panel = document.querySelector('[data-activity-panel="inventory"]');

        return !! panel && ! panel.hasAttribute("hidden") && panel.getBoundingClientRect().height > 0;
    });
}

async function openInventoryPanel(page: Page): Promise<Stop> {
    await startInMain(page);
    await tabUntil(page, (stop) => stop.role === "tab");

    const dir = await direction(page);
    const forward = dir === "rtl" ? "ArrowLeft" : "ArrowRight";
    const tabCount = await page.getByRole("tab").count();

    // The tab that holds the roving tab stop is the selected one, so walk arrows until Inventory is selected.
    for (let index = 0; index < tabCount && ! (await inventoryPanelVisible(page)); index++) {
        await page.keyboard.press(forward);
    }

    await expect.poll(() => inventoryPanelVisible(page)).toBe(true);

    return asStop(await snapshot(page));
}

async function openInventoryDrawer(page: Page, productId: number): Promise<{ addWarehouse: Stop; warehouseName: string }> {
    await openAdmin(page, `admin/products/view/${ productId }`);
    await waitForProductView(page);
    await openInventoryPanel(page);

    const addWarehouse = await tabUntil(page, (stop) => stop.testid === "inventory.add-warehouse");

    expect(addWarehouse.inActivityPanel).toBe("inventory");
    expect(addWarehouse.tag).toBe("BUTTON");

    await page.keyboard.press("Enter");
    await expect.poll(async () => {
        const stop = await snapshot(page);

        return ! stop.ended && stop.role === "menuitem";
    }).toBe(true);

    const menuItem = asStop(await snapshot(page));

    expect(menuItem.accessibleName.length).toBeGreaterThan(0);

    await page.keyboard.press("Enter");
    await expect.poll(() => hasOpenModal(page)).toBe(true);
    await expect.poll(async () => {
        const stop = await snapshot(page);

        return ! stop.ended && stop.inDialog;
    }).toBe(true);

    return { addWarehouse, warehouseName: menuItem.accessibleName };
}

async function tabToControlInInventory(page: Page, control: Locator): Promise<Stop> {
    await resetKeyboardStart(page);
    await openInventoryPanel(page);

    for (let index = 0; index < 12; index++) {
        await page.keyboard.press("Tab");

        const stop = await snapshot(page);

        if (stop.ended || stop.inActivityPanel !== "inventory") {
            break;
        }

        if (await control.evaluate((el) => el === document.activeElement)) {
            return stop;
        }
    }

    throw new Error("inventory control was not reached by Tab");
}

async function addLocationRowAndFocusRemove(page: Page): Promise<Locator> {
    const addMore = await tabUntil(page, (stop) => stop.inDialog && stop.tag === "BUTTON" && stop.type === "button");

    expect(addMore.inDialog).toBe(true);
    expect(addMore.accessibleName.length).toBeGreaterThan(0);

    await page.keyboard.press("Enter");

    const rows = page.locator('[role="dialog"][aria-modal="true"]:visible').last().locator("tbody tr");

    await expect(rows).toHaveCount(1);

    const remove = rows.last().getByRole("button");

    await expect(remove).toHaveCount(1);
    await expect(remove).toHaveAccessibleName(/\S/);

    await page.keyboard.press("Shift+Tab");

    const focused = asStop(await snapshot(page));

    expect(await remove.evaluate((el) => el === document.activeElement)).toBe(true);
    expect(focused.accessibleName.length).toBeGreaterThan(0);

    return rows;
}

test.describe("keyboard-only accessibility audit", () => {
    const suffix = Date.now();
    const tagName = `Kbd Audit Tag ${ suffix }`;
    const productTagName = `Kbd Product Tag ${ suffix }`;
    const WAREHOUSE_COUNT = 6;
    const warehouseName = `Kbd Audit Warehouse ${ suffix }`;
    let productId = 0;
    let leadId = 0;

    test.beforeAll(async ({ browser, baseURL }) => {
        test.setTimeout(180 * 1000);

        const seeder = await AdminSeeder.create(browser, baseURL);

        try {
            const product = await seeder.createProduct({
                name: `Kbd Audit Product ${ suffix }`,
                price: 10,
                quantity: 1,
            });

            productId = product.id;

            const lead = await seeder.createLead({
                title: `Kbd Audit Lead ${ suffix }`,
                value: 100,
            });

            leadId = lead.id;

            const person = await seeder.createPerson({
                name: `Kbd Audit Person ${ suffix }`,
                email: `audit-person-${ suffix }@example.invalid`,
            });

            await seeder.createQuote({
                subject: `Kbd Audit Quote ${ suffix }`,
                personId: person.id,
                product: { ...product, price: 10, quantity: 1 },
            });

            const tag = await seeder.createTag({ name: tagName, color: "#FEE2E2" });

            await seeder.attachTagToLead(leadId, tag.id);

            const productTag = await seeder.createTag({ name: productTagName, color: "#FEE2E2" });

            await seeder.attachTagToProduct(productId, productTag.id);

            for (let index = 0; index < WAREHOUSE_COUNT; index++) {
                await seeder.createWarehouse({
                    name: index === 0 ? warehouseName : `${ warehouseName } ${ index + 1 }`,
                    email: `audit-warehouse-${ index }-${ suffix }@example.invalid`,
                });
            }
        } finally {
            await seeder.close();
        }
    });

    test("skip link reaches main and the focus ring stays visible in light and dark themes", async ({
        adminPage,
    }) => {
        test.setTimeout(120 * 1000);

        await openAdmin(adminPage, "admin/dashboard");
        await expect(adminPage.getByTestId("date-range.control").first()).toBeVisible();
        expect(await isDark(adminPage)).toBe(false);

        await adminPage.keyboard.press("Tab");

        const skipLight = asStop(await snapshot(adminPage));

        expect(skipLight.href).toBe("#main-content");
        expectVisibleRing(skipLight);

        const themeToggle = await tabUntil(adminPage, (stop) => stop.testid === "theme-toggle", 12);

        expectVisibleRing(themeToggle);
        expect(themeToggle.isDark).toBe(false);

        await adminPage.keyboard.press("Enter");
        await expect.poll(() => isDark(adminPage)).toBe(true);

        expectVisibleRing(asStop(await snapshot(adminPage)));

        const skipDark = await shiftTabUntil(adminPage, (stop) => stop.href === "#main-content", 16);

        expectVisibleRing(skipDark);
        expect(skipDark.isDark).toBe(true);

        await adminPage.keyboard.press("Enter");
        await expect.poll(() => adminPage.evaluate(() => document.activeElement?.id ?? "")).toBe("main-content");

        await adminPage.keyboard.press("Tab");

        const firstMain = asStop(await snapshot(adminPage));

        expect(firstMain.inMain).toBe(true);
        expect(firstMain.isDark).toBe(true);
        expectVisibleRing(firstMain);
        expect(firstMain.boxShadow).not.toBe("none");
    });

    test("dashboard main tab order follows the visual reading order", async ({ adminPage }) => {
        test.setTimeout(120 * 1000);

        await openAdmin(adminPage, "admin/dashboard");
        await expect(adminPage.getByTestId("date-range.control").first()).toBeVisible();
        await waitForDashboardReady(adminPage);
        await startInMain(adminPage);

        const dir = await direction(adminPage);
        const stops = await collectMainStops(adminPage);

        expect(stops.length).toBeGreaterThan(2);
        assertReadingOrder(stops, dir, "dashboard");
    });

    test("leads table is a semantic grid with keyboard sorting and visual RTL tab order", async ({
        adminPage,
    }) => {
        test.setTimeout(120 * 1000);

        await openAdmin(adminPage, "admin/leads?view_type=table");
        await waitForGridRows(adminPage);

        await expect(adminPage.getByRole("grid")).toBeVisible();
        await expect.poll(() => adminPage.getByRole("columnheader").count()).toBeGreaterThanOrEqual(8);

        const firstSort = adminPage.getByTestId("datagrid.sort").first();

        await expect(firstSort).toBeVisible();

        const sortBefore = await firstSort.evaluate((el) => ({
            tag: el.tagName,
            sort: el.closest('[role="columnheader"]')?.getAttribute("aria-sort") ?? null,
        }));

        expect(sortBefore.tag).toBe("BUTTON");
        expect(sortBefore.sort).toBe("none");

        await startInMain(adminPage);

        const focusedSort = await tabUntil(adminPage, (stop) => stop.testid === "datagrid.sort");
        const nameBefore = focusedSort.accessibleName;

        expect(focusedSort.sort).toBe("none");

        await adminPage.keyboard.press("Enter");
        await expect.poll(async () => {
            const stop = await snapshot(adminPage);

            return ! stop.ended && stop.testid === "datagrid.sort" && stop.sort !== "none";
        }).toBe(true);

        const focusedSortAfter = asStop(await snapshot(adminPage));

        expect(["ascending", "descending"]).toContain(focusedSortAfter.sort);
        expect(focusedSortAfter.accessibleName).not.toBe(nameBefore);

        await openAdmin(adminPage, "admin/leads?view_type=table");
        await waitForGridRows(adminPage);
        await startInMain(adminPage);

        const dir = await direction(adminPage);
        const stops = await collectMainStops(adminPage);

        expect(stops.some((stop) => stop.testid === "datagrid.header-checkbox")).toBe(true);
        assertReadingOrder(stops, dir, "leads table");
    });

    test("finding KB-04: leads view switcher link has an accessible name", async ({ adminPage }) => {
        test.setTimeout(120 * 1000);

        await openAdmin(adminPage, "admin/leads?view_type=table");
        await waitForGridRows(adminPage);
        await startInMain(adminPage);

        const stops = await collectMainStops(adminPage);
        const switcher = stops.find((stop) => stop.tag === "A" && !! stop.href && stop.href.endsWith("/admin/leads"));

        expect(switcher).toBeDefined();
        expect(switcher?.accessibleName.length ?? 0).toBeGreaterThan(0);
    });

    test("leads kanban tab order is column-by-column and board popovers close on Escape with focus return", async ({
        adminPage,
    }) => {
        test.setTimeout(120 * 1000);

        await openAdmin(adminPage, "admin/leads?view_type=kanban");
        await expect(adminPage.getByTestId("board.toolbar.filter")).toBeVisible();
        await waitForKanbanBoard(adminPage);
        await startInMain(adminPage);

        const dir = await direction(adminPage);
        const stops = await collectMainStops(adminPage, 100);
        const topLevel = stops.filter((stop) => stop.column === null);
        const columns: number[] = [];

        for (const stop of stops) {
            if (stop.column !== null && ! columns.includes(stop.column)) {
                columns.push(stop.column);
            }
        }

        expect(columns.length).toBeGreaterThan(1);
        assertReadingOrder(topLevel, dir, "leads kanban toolbar");

        for (let index = 0; index < columns.length; index++) {
            if (index > 0) {
                if (dir === "rtl") {
                    expect(columns[index]).toBeLessThan(columns[index - 1]);
                } else {
                    expect(columns[index]).toBeGreaterThan(columns[index - 1]);
                }
            }

            assertReadingOrder(
                stops.filter((stop) => stop.column === columns[index]),
                dir,
                `leads kanban column ${ index + 1 }`
            );
        }

        await openAdmin(adminPage, "admin/leads?view_type=kanban");
        await expect(adminPage.getByTestId("board.toolbar.filter")).toBeVisible();
        await waitForKanbanBoard(adminPage);
        await startInMain(adminPage);

        const filterTrigger = await tabUntil(adminPage, (stop) => stop.testid === "board.toolbar.filter");

        expect(filterTrigger.ariaExpanded).toBe("false");

        await adminPage.keyboard.press("Enter");
        await expect.poll(async () => {
            const stop = await snapshot(adminPage);

            return ! stop.ended && stop.testid === "board.toolbar.filter" && stop.ariaExpanded === "true";
        }).toBe(true);
        await adminPage.keyboard.press("Escape");
        await expect.poll(async () => {
            const stop = await snapshot(adminPage);

            return ! stop.ended && stop.testid === "board.toolbar.filter" && stop.ariaExpanded === "false";
        }).toBe(true);

        const columnsTrigger = await tabUntil(adminPage, (stop) => stop.testid === "board.toolbar.columns");

        expect(columnsTrigger.ariaExpanded).toBe("false");

        await adminPage.keyboard.press("Enter");
        await expect.poll(async () => {
            const stop = await snapshot(adminPage);

            return ! stop.ended && stop.testid === "board.toolbar.columns" && stop.ariaExpanded === "true";
        }).toBe(true);
        await adminPage.keyboard.press("Escape");
        await expect.poll(async () => {
            const stop = await snapshot(adminPage);

            return ! stop.ended && stop.testid === "board.toolbar.columns" && stop.ariaExpanded === "false";
        }).toBe(true);

        const pipelineTrigger = await tabUntil(adminPage, (stop) => stop.testid === "board.pipeline-trigger");

        expect(pipelineTrigger.ariaExpanded).toBe("false");

        await adminPage.keyboard.press("Enter");
        await expect.poll(async () => {
            const stop = await snapshot(adminPage);

            return ! stop.ended && stop.testid === "board.pipeline-trigger" && stop.ariaExpanded === "true";
        }).toBe(true);
        await adminPage.keyboard.press("Escape");
        await expect.poll(async () => {
            const stop = await snapshot(adminPage);

            return ! stop.ended && stop.testid === "board.pipeline-trigger" && stop.ariaExpanded === "false";
        }).toBe(true);
    });

    test("lead detail tab order reads the side column before main and the tags popover closes on Escape", async ({
        adminPage,
    }) => {
        test.setTimeout(120 * 1000);

        await openAdmin(adminPage, `admin/leads/view/${ leadId }`);
        await waitForLeadView(adminPage);
        await startInMain(adminPage);

        const dir = await direction(adminPage);
        const stops = await collectMainStops(adminPage, 100);
        const sideStops = stops.filter((stop) => stop.side === "side");
        const mainStops = stops.filter((stop) => stop.side === "main");

        expect(sideStops.length).toBeGreaterThan(2);
        expect(mainStops.length).toBeGreaterThan(2);
        expect(stops.findIndex((stop) => stop.side === "side")).toBeLessThan(
            stops.findIndex((stop) => stop.side === "main")
        );

        if (dir === "rtl") {
            expect(sideStops[0].cx).toBeGreaterThan(mainStops[0].cx);
        } else {
            expect(sideStops[0].cx).toBeLessThan(mainStops[0].cx);
        }

        assertReadingOrder(sideStops, dir, "lead detail side");
        assertReadingOrder(mainStops, dir, "lead detail main");

        await openAdmin(adminPage, `admin/leads/view/${ leadId }`);
        await waitForLeadView(adminPage);
        await startInMain(adminPage);

        const toggle = await tabUntil(adminPage, (stop) => stop.ariaControls === "lead-tags-popover");

        expect(toggle.ariaExpanded).toBe("false");

        await adminPage.keyboard.press("Enter");
        await expect.poll(async () => {
            const stop = await snapshot(adminPage);

            return ! stop.ended && stop.ariaControls === "lead-tags-popover" && stop.ariaExpanded === "true";
        }).toBe(true);
        await expect(adminPage.locator('[id="lead-tags-popover"]')).toBeVisible();

        await adminPage.keyboard.press("Tab");

        const search = asStop(await snapshot(adminPage));

        expect(search.inDialog).toBe(true);
        expect(search.tag).toBe("INPUT");

        await adminPage.keyboard.press("Escape");
        await expect.poll(() => adminPage.evaluate(() => document.getElementById("lead-tags-popover") === null)).toBe(true);

        const returned = asStop(await snapshot(adminPage));

        expect(returned.ariaControls).toBe("lead-tags-popover");
        expect(returned.ariaExpanded).toBe("false");
    });

    test("tags confirm guard keeps the popover open while a confirm is pending", async ({ adminPage }) => {
        test.setTimeout(120 * 1000);

        await openAdmin(adminPage, `admin/leads/view/${ leadId }`);
        await waitForLeadView(adminPage);
        await startInMain(adminPage);

        const toggle = await tabUntil(adminPage, (stop) => stop.ariaControls === "lead-tags-popover");

        await adminPage.keyboard.press("Enter");
        await expect(adminPage.locator('[id="lead-tags-popover"]')).toBeVisible();

        await adminPage.keyboard.press("Shift+Tab");

        const remove = asStop(await snapshot(adminPage));

        expect(remove.tag).toBe("BUTTON");
        expect(remove.ariaLabel ?? "").toContain(tagName);

        await adminPage.keyboard.press("Enter");
        await expect.poll(() => confirmIsVisible(adminPage)).toBe(true);
        expect(await adminPage.evaluate(() => document.getElementById("lead-tags-popover") !== null)).toBe(true);

        await adminPage.keyboard.press("Escape");

        expect(await adminPage.evaluate(() => document.getElementById("lead-tags-popover") !== null)).toBe(true);
        expect(await adminPage.evaluate(() => {
            return document.querySelector('[aria-controls="lead-tags-popover"]')?.getAttribute("aria-expanded");
        })).toBe("true");
        expect(toggle.ariaControls).toBe("lead-tags-popover");
    });

    test("product view tab order reads the side column before main", async ({ adminPage }) => {
        test.setTimeout(120 * 1000);

        await openAdmin(adminPage, `admin/products/view/${ productId }`);
        await waitForProductView(adminPage);
        await startInMain(adminPage);

        const dir = await direction(adminPage);
        const stops = await collectMainStops(adminPage, 80);
        const tabIndex = stops.findIndex((stop) => stop.role === "tab");

        expect(tabIndex).toBeGreaterThan(0);

        assertReadingOrder(stops.slice(0, tabIndex), dir, "product view side");
        assertReadingOrder(stops.slice(tabIndex), dir, "product view main");
    });

    test("product view activity tabs and warehouse menu operate from the keyboard", async ({ adminPage }) => {
        test.setTimeout(120 * 1000);

        await openAdmin(adminPage, `admin/products/view/${ productId }`);
        await waitForProductView(adminPage);
        await startInMain(adminPage);

        const dir = await direction(adminPage);
        const forward = dir === "rtl" ? "ArrowLeft" : "ArrowRight";
        const backward = dir === "rtl" ? "ArrowRight" : "ArrowLeft";

        const initialTab = await tabUntil(adminPage, (stop) => stop.role === "tab");

        expect(initialTab.accessibleName.length).toBeGreaterThan(0);

        await adminPage.keyboard.press(forward);
        const nextTab = asStop(await snapshot(adminPage));

        expect(nextTab.role).toBe("tab");
        expect(nextTab.accessibleName).not.toBe(initialTab.accessibleName);

        await adminPage.keyboard.press(backward);
        await expect.poll(async () => {
            const stop = await snapshot(adminPage);

            return ! stop.ended && stop.role === "tab" && stop.accessibleName === initialTab.accessibleName;
        }).toBe(true);

        for (let index = 0; index < 4; index++) {
            await adminPage.keyboard.press(forward);
        }

        await expect.poll(async () => {
            const stop = await snapshot(adminPage);

            return ! stop.ended && stop.role === "tab";
        }).toBe(true);
        await expect.poll(() => adminPage.evaluate(() => {
            const panel = document.querySelector('[data-activity-panel="inventory"]');

            return !! panel && ! panel.hasAttribute("hidden") && panel.getBoundingClientRect().height > 0;
        })).toBe(true);

        const activeTab = asStop(await snapshot(adminPage));

        expect(activeTab.role).toBe("tab");

        await adminPage.keyboard.press("Tab");

        const addWarehouse = asStop(await snapshot(adminPage));

        expect(addWarehouse.inActivityPanel).toBe("inventory");
        expect(addWarehouse.tag).toBe("BUTTON");

        await adminPage.keyboard.press("Enter");
        await expect.poll(async () => {
            const stop = await snapshot(adminPage);

            return ! stop.ended && stop.role === "menuitem";
        }).toBe(true);

        const menuItem = asStop(await snapshot(adminPage));

        expect(menuItem.accessibleName.length).toBeGreaterThan(0);

        await adminPage.keyboard.press("Escape");
        await expect.poll(async () => {
            const stop = await snapshot(adminPage);

            return ! stop.ended && stop.inActivityPanel === "inventory" && stop.tag === "BUTTON";
        }).toBe(true);
    });

    test("product inventory drawer traps Tab and closes on Escape", async ({ adminPage }) => {
        test.setTimeout(120 * 1000);

        await openInventoryDrawer(adminPage, productId);

        const seen = new Set<string>();

        for (let index = 0; index < 12; index++) {
            const stop = asStop(await snapshot(adminPage));

            expect(stop.inDialog).toBe(true);
            seen.add(`${ stop.tag }:${ stop.testid ?? stop.ariaLabel ?? stop.text }`);

            await adminPage.keyboard.press("Tab");
        }

        expect(seen.size).toBeGreaterThanOrEqual(2);
        expect(asStop(await snapshot(adminPage)).inDialog).toBe(true);

        await adminPage.keyboard.press("Escape");
        await expect.poll(() => hasOpenModal(adminPage)).toBe(false);
        await expect.poll(() => adminPage.evaluate(() => {
            return [...document.querySelectorAll('[role="dialog"][aria-modal="true"]')].every((el) => {
                const rect = el.getBoundingClientRect();

                return rect.width === 0 || rect.height === 0;
            });
        })).toBe(true);
    });

    test("finding KB-02: product inventory drawer returns focus to the Add Warehouse trigger on Escape", async ({
        adminPage,
    }) => {
        test.setTimeout(120 * 1000);

        const { addWarehouse } = await openInventoryDrawer(adminPage, productId);

        await adminPage.keyboard.press("Escape");
        await expect.poll(() => hasOpenModal(adminPage)).toBe(false);

        const focused = asStop(await snapshot(adminPage));

        expect(focused.tag).toBe(addWarehouse.tag);
        expect(focused.inActivityPanel).toBe(addWarehouse.inActivityPanel);
        expect(focused.accessibleName).toBe(addWarehouse.accessibleName);
    });

    test("finding KB-03a: product inventory row Assign control is reachable from the keyboard", async ({
        adminPage,
    }) => {
        test.setTimeout(120 * 1000);

        const { warehouseName } = await openInventoryDrawer(adminPage, productId);

        await adminPage.keyboard.press("Escape");
        await expect.poll(() => hasOpenModal(adminPage)).toBe(false);

        const rowIndex = await adminPage.evaluate((name) => {
            const rows = [...document.querySelectorAll('[data-activity-panel="inventory"] tbody tr')];

            return rows.findIndex((row) => (row.textContent ?? "").includes(name));
        }, warehouseName);

        expect(rowIndex).toBeGreaterThanOrEqual(0);

        const row = adminPage.locator('[data-activity-panel="inventory"] tbody tr').nth(rowIndex);

        await expect(row).toBeVisible();

        const assign = row.getByRole("button");

        await expect(assign).toHaveCount(1);
        await expect(assign).toHaveAccessibleName(/\S/);

        const enterStop = await tabToControlInInventory(adminPage, assign);

        expect(enterStop.accessibleName.length).toBeGreaterThan(0);

        await adminPage.keyboard.press("Enter");
        await expect.poll(() => hasOpenModal(adminPage)).toBe(true);

        await adminPage.keyboard.press("Escape");
        await expect.poll(() => hasOpenModal(adminPage)).toBe(false);

        const spaceStop = await tabToControlInInventory(adminPage, assign);

        expect(spaceStop.accessibleName.length).toBeGreaterThan(0);

        await adminPage.keyboard.press("Space");
        await expect.poll(() => hasOpenModal(adminPage)).toBe(true);
    });

    test("finding KB-03b: product inventory location remove control is reachable from the keyboard", async ({
        adminPage,
    }) => {
        test.setTimeout(120 * 1000);

        await openInventoryDrawer(adminPage, productId);

        let rows = await addLocationRowAndFocusRemove(adminPage);

        await adminPage.keyboard.press("Enter");
        await expect(rows).toHaveCount(0);

        await adminPage.keyboard.press("Escape");
        await expect.poll(() => hasOpenModal(adminPage)).toBe(false);

        await openInventoryDrawer(adminPage, productId);

        rows = await addLocationRowAndFocusRemove(adminPage);

        await adminPage.keyboard.press("Space");
        await expect(rows).toHaveCount(0);
    });

    test("finding KB-02: assigning the last unassigned warehouse returns drawer focus to the inventory panel", async ({
        adminPage,
    }) => {
        test.setTimeout(180 * 1000);

        await openAdmin(adminPage, `admin/products/view/${ productId }`);
        await waitForProductView(adminPage);
        await openInventoryPanel(adminPage);

        const menuItems = adminPage.locator('[data-activity-panel="inventory"] [role="menuitem"]');

        await expect.poll(() => menuItems.count()).toBeGreaterThanOrEqual(WAREHOUSE_COUNT);

        const unassignedWarehouses = await menuItems.count();

        let assigned = 0;

        for (let attempt = 0; attempt < unassignedWarehouses; attempt++) {
            if ((asStop(await snapshot(adminPage))).testid !== "inventory.add-warehouse") {
                await tabUntil(adminPage, (stop) => stop.testid === "inventory.add-warehouse");
            }

            const trigger = asStop(await snapshot(adminPage));

            expect(trigger.inActivityPanel).toBe("inventory");
            expect(trigger.tag).toBe("BUTTON");

            await adminPage.keyboard.press("Enter");
            await expect.poll(async () => {
                const stop = await snapshot(adminPage);

                return ! stop.ended && stop.role === "menuitem";
            }).toBe(true);

            const menuItem = asStop(await snapshot(adminPage));

            expect(menuItem.accessibleName.length).toBeGreaterThan(0);

            await adminPage.keyboard.press("Enter");
            await expect.poll(() => hasOpenModal(adminPage)).toBe(true);
            await expect.poll(async () => {
                const stop = await snapshot(adminPage);

                return ! stop.ended && stop.inDialog;
            }).toBe(true);

            await adminPage.keyboard.press("Escape");
            await expect.poll(() => hasOpenModal(adminPage)).toBe(false);

            const focused = asStop(await snapshot(adminPage));

            expect(focused.inActivityPanel).toBe("inventory");
            assigned++;

            const triggerStillMounted = await adminPage.evaluate(() => {
                return !! document.querySelector('[data-activity-panel="inventory"] [data-testid="inventory.add-warehouse"]');
            });

            if (triggerStillMounted) {
                expect(focused.testid).toBe("inventory.add-warehouse");
                expect(focused.tag).toBe(trigger.tag);
                expect(focused.accessibleName).toBe(trigger.accessibleName);

                continue;
            }

            expect(focused.testid).toBe("inventory.panel");
            expect(assigned).toBe(unassignedWarehouses);

            return;
        }

        throw new Error("the Add Warehouse trigger never went away");
    });

    test("persons listing tab order follows the visual reading order", async ({ adminPage }) => {
        test.setTimeout(120 * 1000);

        await openAdmin(adminPage, "admin/contacts/persons");
        await waitForGridRows(adminPage);
        await startInMain(adminPage);

        const dir = await direction(adminPage);
        const stops = await collectMainStops(adminPage);

        expect(stops.length).toBeGreaterThan(5);
        assertReadingOrder(stops, dir, "persons listing");
    });

    test("quotes listing tab order follows the visual reading order across a horizontally scrolled table", async ({
        adminPage,
    }) => {
        test.setTimeout(120 * 1000);

        await openAdmin(adminPage, "admin/quotes");
        await waitForGridRows(adminPage);
        await startInMain(adminPage);

        const dir = await direction(adminPage);
        const stops = await collectMainStops(adminPage);

        expect(stops.length).toBeGreaterThan(5);
        assertReadingOrder(stops, dir, "quotes listing");
    });

    test("products listing tab order follows the visual reading order", async ({ adminPage }) => {
        test.setTimeout(120 * 1000);

        await openAdmin(adminPage, "admin/products");
        await waitForGridRows(adminPage);
        await startInMain(adminPage);

        const dir = await direction(adminPage);
        const stops = await collectMainStops(adminPage);

        expect(stops.length).toBeGreaterThan(5);
        assertReadingOrder(stops, dir, "products listing");
    });

    test("settings hub cards tab row by row in the visual reading order", async ({ adminPage }) => {
        test.setTimeout(120 * 1000);

        await openAdmin(adminPage, "admin/settings/settings");
        await expect(adminPage.getByTestId("settings.card").first()).toBeVisible();
        await startInMain(adminPage);

        const dir = await direction(adminPage);
        const stops = await collectMainStops(adminPage, 60);

        expect(stops.filter((stop) => stop.testid === "settings.card").length).toBeGreaterThan(5);
        assertReadingOrder(stops, dir, "settings hub");
    });

    test("settings users legacy grid exposes grid semantics, RTL tab order, and a visible sr-only select-all ring", async ({
        adminPage,
    }) => {
        test.setTimeout(120 * 1000);

        await openAdmin(adminPage, "admin/settings/users");
        await expect(adminPage.getByTestId("datagrid.action.edit").first()).toBeVisible();

        await expect(adminPage.getByRole("grid")).toBeVisible();
        await expect.poll(() => adminPage.getByRole("columnheader").count()).toBeGreaterThanOrEqual(7);

        const header = await adminPage.getByRole("columnheader").nth(1).evaluate((el) => ({
            sort: el.getAttribute("aria-sort"),
            hasButton: !! el.querySelector("button"),
        }));

        expect(header.sort).toBe("none");
        expect(header.hasButton).toBe(true);

        await startInMain(adminPage);

        const dir = await direction(adminPage);
        const stops = await collectMainStops(adminPage, 80);

        expect(stops.some((stop) => stop.testid === "datagrid.action.edit")).toBe(true);
        assertReadingOrder(stops, dir, "settings users");

        await openAdmin(adminPage, "admin/settings/users");
        await expect(adminPage.getByTestId("datagrid.action.edit").first()).toBeVisible();
        await startInMain(adminPage);

        const selectAll = await tabUntil(adminPage, (stop) => stop.id === "mass_action_select_all_records");

        expect(selectAll.tag).toBe("INPUT");
        expect(selectAll.focusVisible).toBe(true);

        const siblingRing = await adminPage.evaluate(() => {
            const el = document.activeElement;
            const sibling = el?.nextElementSibling;

            if (! sibling) {
                return null;
            }

            const styles = getComputedStyle(sibling);

            return {
                outlineStyle: styles.outlineStyle,
                outlineWidth: styles.outlineWidth,
                boxShadow: styles.boxShadow,
            };
        });

        expect(siblingRing).not.toBeNull();
        expect(siblingRing?.outlineStyle).not.toBe("none");
        expect(parseFloat(siblingRing?.outlineWidth ?? "0")).toBeGreaterThanOrEqual(2);
        expect(siblingRing?.boxShadow).not.toBe("none");
    });

    test("crm-lts2: legacy settings filter toggle and row checkbox are reachable by Tab", async ({ adminPage }) => {
        test.setTimeout(120 * 1000);

        await openAdmin(adminPage, "admin/settings/users");
        await expect(adminPage.getByTestId("datagrid.row").first()).toBeVisible();

        const filter = adminPage.getByTestId("datagrid.filters.toggle").first();

        await expect(filter).toBeVisible();

        const filterInfo = await filter.evaluate((el) => ({
            tabIndex: el.tabIndex,
            role: el.getAttribute("role"),
        }));

        expect(filterInfo.tabIndex >= 0 || filterInfo.role === "button").toBe(true);

        const checkboxInfo = await adminPage.evaluate(() => {
            const row = document.querySelector('[data-testid="datagrid.row"]');
            const input = row?.querySelector('input[type="checkbox"]');
            const styles = input ? getComputedStyle(input) : null;

            return {
                found: !! input,
                tabIndex: input?.tabIndex ?? -1,
                display: styles?.display ?? "missing",
            };
        });

        expect(checkboxInfo.found).toBe(true);
        expect(checkboxInfo.display).not.toBe("none");
        expect(checkboxInfo.tabIndex).toBeGreaterThanOrEqual(0);
    });

    test("settings tags create modal traps focus, closes on Escape, and returns focus to its trigger", async ({
        adminPage,
    }) => {
        test.setTimeout(120 * 1000);

        await openAdmin(adminPage, "admin/settings/tags");
        await expect(adminPage.getByTestId("datagrid.action.edit").first()).toBeVisible();
        await startInMain(adminPage);

        const create = await tabUntil(adminPage, (stop) => stop.tag === "BUTTON" && stop.inMain);

        await adminPage.keyboard.press("Enter");
        await expect.poll(() => adminPage.getByRole("dialog").count()).toBe(1);
        await expect(adminPage.getByRole("dialog")).toBeVisible();
        await expect(adminPage.getByRole("dialog")).toHaveAttribute("aria-modal", "true");
        await expect.poll(async () => {
            const stop = await snapshot(adminPage);

            return ! stop.ended && stop.inDialog;
        }).toBe(true);

        const seen = new Set<string>();

        for (let index = 0; index < 8; index++) {
            const stop = asStop(await snapshot(adminPage));

            expect(stop.inDialog).toBe(true);
            seen.add(`${ stop.tag }:${ stop.testid ?? stop.id ?? stop.text }`);

            await adminPage.keyboard.press("Tab");
        }

        expect(seen.size).toBeGreaterThanOrEqual(3);

        await adminPage.keyboard.press("Escape");
        await expect.poll(() => adminPage.getByRole("dialog").count()).toBe(0);

        const returned = asStop(await snapshot(adminPage));

        expect(returned.tag).toBe("BUTTON");
        expect(returned.inMain).toBe(true);
        expect(returned.accessibleName).toBe(create.accessibleName);
    });

    test("settings tags below xl exposes keyboard-operable card actions including edit modal and delete confirm", async ({
        adminPage,
    }) => {
        test.setTimeout(120 * 1000);

        await adminPage.setViewportSize({ width: 1024, height: 900 });
        await openAdmin(adminPage, "admin/settings/tags");
        await waitForVisibleCardAction(adminPage);
        await startInMain(adminPage);

        const edit = await tabUntil(adminPage, (stop) => {
            return stop.tag === "A" && stop.role === "button" && stop.inMain;
        }, 120);

        expect(edit.accessibleName.length).toBeGreaterThan(0);

        await adminPage.keyboard.press("Enter");
        await expect.poll(() => adminPage.getByRole("dialog").count()).toBe(1);
        await expect(adminPage.getByRole("dialog")).toBeVisible();
        await expect.poll(async () => {
            const stop = await snapshot(adminPage);

            return ! stop.ended && stop.inDialog;
        }).toBe(true);

        await adminPage.keyboard.press("Escape");
        await expect.poll(() => adminPage.getByRole("dialog").count()).toBe(0);

        const returned = asStop(await snapshot(adminPage));

        expect(returned.tag).toBe("A");
        expect(returned.role).toBe("button");
        expect(returned.ariaLabel).toBe(edit.ariaLabel);
        expect(returned.inMain).toBe(true);

        await adminPage.keyboard.press("Tab");

        const remove = asStop(await snapshot(adminPage));

        expect(remove.tag).toBe("A");
        expect(remove.role).toBe("button");
        expect(remove.inMain).toBe(true);
        expect(remove.ariaLabel).not.toBe(edit.ariaLabel);

        await adminPage.keyboard.press("Enter");
        await expect.poll(() => confirmIsVisible(adminPage)).toBe(true);
    });

    test("finding KB-01: confirm modal exposes dialog semantics, traps focus, closes on Escape, and returns focus", async ({
        adminPage,
    }) => {
        test.setTimeout(120 * 1000);

        await openAdmin(adminPage, "admin/settings/users");
        await expect(adminPage.getByTestId("datagrid.action.delete").first()).toBeVisible();
        await startInMain(adminPage);
        await tabUntil(adminPage, (stop) => stop.testid === "datagrid.action.delete");
        await adminPage.keyboard.press("Enter");
        await expect.poll(() => confirmIsVisible(adminPage)).toBe(true);

        const dialog = adminPage.locator('[role="dialog"], [role="alertdialog"]');

        await expect(dialog).toBeVisible();
        await expect(dialog).toHaveAttribute("aria-modal", "true");
        await expect.poll(async () => {
            const stop = await snapshot(adminPage);

            return ! stop.ended && stop.inDialog;
        }).toBe(true);

        for (let index = 0; index < 5; index++) {
            await adminPage.keyboard.press("Tab");

            const stop = asStop(await snapshot(adminPage));

            expect(stop.inDialog).toBe(true);
        }

        await adminPage.keyboard.press("Escape");
        await expect.poll(() => confirmIsVisible(adminPage)).toBe(false);

        const returned = asStop(await snapshot(adminPage));

        expect(returned.testid).toBe("datagrid.action.delete");
    });

    test("product tags dropdown follows the keyboard dropdown contract", async ({ adminPage }) => {
        test.setTimeout(120 * 1000);

        await openAdmin(adminPage, `admin/products/view/${ productId }`);
        await waitForProductView(adminPage);
        await startInMain(adminPage);

        const toggle = await tabUntil(adminPage, (stop) => {
            return stop.ariaHaspopup === "dialog" && stop.ariaExpanded === "false";
        });

        expect(toggle.ariaControls).toBeTruthy();

        const panelId = toggle.ariaControls as string;
        const panel = adminPage.locator(`[id="${ panelId }"]`);

        await expect(panel).toBeHidden();
        await expect(panel).toHaveAttribute("role", "dialog");

        await adminPage.keyboard.press("Enter");
        await expect.poll(async () => {
            const stop = await snapshot(adminPage);

            return ! stop.ended && stop.inDialog;
        }).toBe(true);
        await expect(panel).toBeVisible();
        await expect.poll(() => adminPage.evaluate((id) => {
            return document.querySelector(`[aria-controls="${ id }"]`)?.getAttribute("aria-expanded");
        }, panelId)).toBe("true");

        const search = asStop(await snapshot(adminPage));

        expect(search.inDialog).toBe(true);
        expect(search.tag).toBe("INPUT");

        await adminPage.keyboard.press("Tab");

        const colorTrigger = asStop(await snapshot(adminPage));

        expect(colorTrigger.testid).toBe("tags.color-trigger");
        expect(colorTrigger.ariaHaspopup).toBe("menu");

        await adminPage.keyboard.press("Enter");
        await expect.poll(async () => {
            const stop = await snapshot(adminPage);

            return ! stop.ended && stop.role === "menuitem";
        }).toBe(true);

        const firstItem = asStop(await snapshot(adminPage));

        await adminPage.keyboard.press("ArrowDown");

        const nextItem = asStop(await snapshot(adminPage));

        expect(nextItem.role).toBe("menuitem");
        expect(nextItem.accessibleName).not.toBe(firstItem.accessibleName);

        await adminPage.keyboard.press("Escape");
        await expect.poll(async () => {
            const stop = await snapshot(adminPage);

            return ! stop.ended && stop.testid === "tags.color-trigger" && stop.ariaExpanded === "false";
        }).toBe(true);
        await expect(panel).toBeVisible();

        await adminPage.keyboard.press("Escape");
        await expect.poll(async () => {
            const stop = await snapshot(adminPage);

            return ! stop.ended && stop.ariaControls === panelId && stop.ariaExpanded === "false";
        }).toBe(true);
        await expect(panel).toBeHidden();

        await adminPage.keyboard.press("Space");
        await expect(panel).toBeVisible();
        await expect.poll(() => adminPage.evaluate((id) => {
            return document.querySelector(`[aria-controls="${ id }"]`)?.getAttribute("aria-expanded");
        }, panelId)).toBe("true");

        await adminPage.keyboard.press("Escape");
        await expect.poll(async () => {
            const stop = await snapshot(adminPage);

            return ! stop.ended && stop.ariaControls === panelId && stop.ariaExpanded === "false";
        }).toBe(true);
        await expect(panel).toBeHidden();
    });

    test("settings attributes create form tabs card by card in visual order with visible focus rings", async ({
        adminPage,
    }) => {
        test.setTimeout(120 * 1000);

        await openAdmin(adminPage, "admin/settings/attributes/create");
        await expect(adminPage.getByTestId("form.toggle.quick_add")).toBeVisible();
        await startInMain(adminPage);

        const stops = await collectMainStops(adminPage, 40);
        const saveIndex = stops.findIndex((stop) => stop.tag === "BUTTON" && stop.type === "submit");

        expect(saveIndex).toBeGreaterThanOrEqual(0);

        const save = stops[saveIndex];
        const fieldStops = stops.slice(saveIndex + 1);
        const ids = fieldStops.map((stop) => stop.id).filter((id): id is string => !! id);

        expectVisibleRing(save);
        expect(ids).toEqual(["name", "quick_add", "code", "type", "entity_type", "is_required", "is_unique"]);

        const nameField = fieldStops[0];
        const quickAdd = fieldStops[1];
        const codeField = fieldStops[2];
        const typeField = fieldStops[3];
        const entityField = fieldStops[4];
        const requiredField = fieldStops[5];
        const uniqueField = fieldStops[6];

        expect(quickAdd.top).toBeGreaterThan(nameField.top);
        expect(typeField.top).toBeGreaterThan(codeField.top);
        expect(entityField.top).toBeGreaterThan(typeField.top);
        expect(requiredField.top).toBeGreaterThan(entityField.top);
        expect(uniqueField.top).toBeGreaterThan(requiredField.top);

        const dir = await direction(adminPage);

        if (dir === "rtl") {
            expect(nameField.cx).toBeGreaterThan(codeField.cx);
        } else {
            expect(nameField.cx).toBeLessThan(codeField.cx);
        }

        expectVisibleRing(nameField);
        expectVisibleRing(typeField);
    });
});
