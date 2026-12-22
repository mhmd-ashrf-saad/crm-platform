import { expect, test } from "../fixtures/AdminFixtures";

import { csrfHeaders } from "../utils/acl";
import { AdminSeeder } from "../utils/seeding";

test.describe("dropdown keyboard contract", () => {
    const suffix = Date.now();
    const tagName = `KbdTag ${suffix}`;
    let productId = 0;
    let leadId = 0;

    test.beforeAll(async ({ browser, baseURL }) => {
        test.setTimeout(180 * 1000);

        const seeder = await AdminSeeder.create(browser, baseURL);

        try {
            const product = await seeder.createProduct({
                name: `Kbd Product ${suffix}`,
                price: 10,
                quantity: 1,
            });

            productId = product.id;

            const lead = await seeder.createLead({
                title: `Kbd Lead ${suffix}`,
                value: 100,
            });

            leadId = lead.id;
        } finally {
            await seeder.close();
        }
    });

    test("shared dropdown toggles, navigates, closes on Escape and nests colour menus", async ({
        adminPage,
    }) => {
        test.setTimeout(120 * 1000);

        const headers = {
            ...(await csrfHeaders(adminPage.context())),
            Accept: "application/json",
        };

        const tagResponse = await adminPage.request.post("admin/settings/tags/create", {
            form: { name: tagName, color: "#FEE2E2" },
            headers,
            failOnStatusCode: false,
        });

        const tagBody = await tagResponse.text();

        expect(tagResponse.ok(), tagBody).toBeTruthy();

        const tagPayload = JSON.parse(tagBody);
        const tagId = (tagPayload.data ?? tagPayload).id;

        const searchableTagResponse = await adminPage.request.post("admin/settings/tags/create", {
            form: { name: `KbdSearchTag ${suffix}`, color: "#FEE2E2" },
            headers,
            failOnStatusCode: false,
        });

        expect(searchableTagResponse.ok(), await searchableTagResponse.text()).toBeTruthy();

        const attachResponse = await adminPage.request.post(`admin/products/${productId}/tags`, {
            form: { tag_id: String(tagId) },
            headers,
            failOnStatusCode: false,
        });

        expect(attachResponse.ok(), await attachResponse.text()).toBeTruthy();

        await adminPage.goto(`admin/products/view/${productId}`);

        const toggle = adminPage.getByRole("button", { name: "Tags", exact: true });

        await expect(toggle).toBeVisible();
        await expect(toggle).toHaveAttribute("aria-haspopup", "dialog");
        await expect(toggle).toHaveAttribute("aria-expanded", "false");

        const panelId = await toggle.getAttribute("aria-controls");

        expect(panelId).toBeTruthy();

        const panel = adminPage.locator(`[id="${panelId}"]`);

        await expect(panel).toBeHidden();
        await expect(panel).toHaveAttribute("role", "dialog");

        await toggle.focus();
        await adminPage.keyboard.press("Enter");
        await expect(toggle).toHaveAttribute("aria-expanded", "true");
        await expect(panel).toBeVisible();
        await expect(panel).toHaveAccessibleName("Tags");

        const search = panel.getByRole("textbox");

        await expect(search).toBeFocused();

        await adminPage.keyboard.press("Tab");
        const colorTrigger = panel.getByTestId("tags.color-trigger");
        await expect(colorTrigger).toBeFocused();
        await expect(panel).toBeVisible();

        await search.focus();
        await adminPage.keyboard.press("ArrowDown");
        await expect(colorTrigger).toBeFocused();

        await adminPage.keyboard.press("Escape");
        await expect(toggle).toHaveAttribute("aria-expanded", "false");
        await expect(panel).toBeHidden();
        await expect(toggle).toBeFocused();

        await adminPage.keyboard.press("Space");
        await expect(toggle).toHaveAttribute("aria-expanded", "true");
        await expect(panel).toBeVisible();

        await adminPage.keyboard.press("ArrowUp");
        const detach = panel.getByTestId("tags.detach");
        await expect(detach).toBeFocused();
        await adminPage.keyboard.press("ArrowDown");
        await expect(search).toBeFocused();
        await adminPage.keyboard.press("ArrowDown");
        await expect(colorTrigger).toBeFocused();
        await adminPage.keyboard.press("Escape");
        await expect(toggle).toHaveAttribute("aria-expanded", "false");
        await expect(toggle).toBeFocused();

        await toggle.click();
        await expect(panel).toBeVisible();

        await expect(colorTrigger).toHaveAttribute("aria-haspopup", "menu");

        const menuId = await colorTrigger.getAttribute("aria-controls");

        expect(menuId).toBeTruthy();

        const menu = adminPage.locator(`[id="${menuId}"]`);

        await expect(menu).toHaveAttribute("role", "menu");

        await colorTrigger.click();
        await expect(colorTrigger).toHaveAttribute("aria-expanded", "true");
        await expect(menu).toBeVisible();

        const items = menu.getByRole("menuitem");

        await expect(items).toHaveCount(6);
        await expect(items.nth(0)).toBeFocused();

        await adminPage.keyboard.press("ArrowDown");
        await expect(items.nth(1)).toBeFocused();
        await adminPage.keyboard.press("ArrowDown");
        await expect(items.nth(2)).toBeFocused();
        await adminPage.keyboard.press("ArrowUp");
        await expect(items.nth(1)).toBeFocused();

        await adminPage.keyboard.press("Enter");
        await expect(menu).toBeHidden();

        const chip = panel.getByTestId("tags.chip");

        await expect(chip).toContainText(tagName);
        await expect.poll(() => chip.evaluate((el) => (el as HTMLElement).style.backgroundColor)).toBe("rgb(255, 237, 213)");
        await expect(panel).toBeVisible();

        await colorTrigger.click();
        await expect(items.nth(0)).toBeFocused();
        await adminPage.keyboard.press("ArrowDown");
        await adminPage.keyboard.press("ArrowDown");
        await expect(items.nth(2)).toBeFocused();
        await adminPage.keyboard.press("Space");
        await expect(menu).toBeHidden();
        await expect.poll(() => chip.evaluate((el) => (el as HTMLElement).style.backgroundColor)).toBe("rgb(254, 243, 199)");

        await colorTrigger.click();
        await expect(items.nth(0)).toBeFocused();
        await adminPage.keyboard.press("Tab");
        await expect(menu).toBeHidden();
        await expect(colorTrigger).toBeFocused();

        const searchableTagName = `KbdSearchTag ${suffix}`;

        await search.fill(searchableTagName);
        const searchResult = panel.getByRole("option", { name: searchableTagName });
        await expect(searchResult).toBeVisible();
        await searchResult.focus();
        await adminPage.keyboard.press("Enter");
        await expect(search).toBeFocused();
        await expect(search).toHaveValue("");
        await expect(panel).toBeVisible();
        await expect(panel.getByTestId("tags.chip").last()).toContainText(searchableTagName);

        const createdTagName = `KbdNewTag ${suffix}`;

        await search.fill(createdTagName);
        const createOption = panel.getByRole("option", { name: new RegExp(createdTagName) });
        await expect(createOption).toBeVisible();
        await createOption.focus();
        await adminPage.keyboard.press("Space");
        await expect(search).toBeFocused();
        await expect(search).toHaveValue("");
        await expect(panel.getByTestId("tags.chip").last()).toContainText(createdTagName);
    });

    test("tags and kanban islands close on Escape and return focus to their triggers", async ({
        adminPage,
    }) => {
        await adminPage.goto(`admin/leads/view/${leadId}`);

        const tagsToggle = adminPage.getByRole("button", { name: "Manage tags", exact: true });

        await expect(tagsToggle).toBeVisible();
        await expect(tagsToggle).toHaveAttribute("aria-haspopup", "dialog");
        await expect(tagsToggle).toHaveAttribute("aria-expanded", "false");

        await tagsToggle.click();
        await expect(tagsToggle).toHaveAttribute("aria-expanded", "true");

        const tagsPanelId = await tagsToggle.getAttribute("aria-controls");

        expect(tagsPanelId).toBeTruthy();

        const tagsPanel = adminPage.locator(`[id="${tagsPanelId}"]`);

        await expect(tagsPanel).toBeVisible();
        await tagsPanel.getByRole("searchbox").focus();
        await adminPage.keyboard.press("Escape");
        await expect(tagsPanel).toHaveCount(0);
        await expect(tagsToggle).toHaveAttribute("aria-expanded", "false");
        await expect(tagsToggle).toBeFocused();

        await tagsToggle.click();
        await expect(tagsPanel).toBeVisible();
        await adminPage.getByRole("link", { name: "Skip to main content" }).focus();
        await expect(tagsToggle).toHaveAttribute("aria-expanded", "true");
        await adminPage.keyboard.press("Escape");
        await expect(tagsPanel).toHaveCount(0);
        await expect(tagsToggle).toHaveAttribute("aria-expanded", "false");
        await expect(tagsToggle).toBeFocused();

        await adminPage.goto("admin/leads?view_type=kanban");

        const filterTrigger = adminPage.getByTestId("board.toolbar.filter");

        await expect(filterTrigger).toBeVisible();
        await filterTrigger.click();
        await expect(filterTrigger).toHaveAttribute("aria-expanded", "true");
        await adminPage.keyboard.press("Escape");
        await expect(filterTrigger).toHaveAttribute("aria-expanded", "false");
        await expect(filterTrigger).toBeFocused();

        const columnsTrigger = adminPage.getByTestId("board.toolbar.columns");

        await columnsTrigger.click();
        await expect(columnsTrigger).toHaveAttribute("aria-expanded", "true");
        await adminPage.keyboard.press("Escape");
        await expect(columnsTrigger).toHaveAttribute("aria-expanded", "false");
        await expect(columnsTrigger).toBeFocused();

        const pipelineTrigger = adminPage.getByTestId("board.pipeline-trigger");

        await pipelineTrigger.click();
        await expect(pipelineTrigger).toHaveAttribute("aria-expanded", "true");
        await adminPage.keyboard.press("Escape");
        await expect(pipelineTrigger).toHaveAttribute("aria-expanded", "false");
        await expect(pipelineTrigger).toBeFocused();
    });

    test("webhook menu toggle opens on Enter and restores focus after choosing an item", async ({
        adminPage,
    }) => {
        await adminPage.goto("admin/settings/webhooks/create");

        await adminPage.locator("input#raw").check({ force: true });

        const toggle = adminPage.getByRole("button", { name: /^\s*Json\b/ });

        await expect(toggle).toBeVisible();
        await expect(toggle).toHaveAttribute("aria-haspopup", "menu");
        await toggle.focus();
        await adminPage.keyboard.press("Enter");
        await expect(toggle).toHaveAttribute("aria-expanded", "true");

        const menuId = await toggle.getAttribute("aria-controls");

        expect(menuId).toBeTruthy();

        const menu = adminPage.locator(`[id="${menuId}"]`);

        await expect(menu).toBeVisible();
        await expect(menu).toHaveAttribute("role", "menu");

        const items = menu.getByRole("menuitem");

        await expect(items).toHaveCount(2);
        await expect(items.nth(0)).toBeFocused();

        await adminPage.keyboard.press("ArrowDown");
        await expect(items.nth(1)).toBeFocused();
        await adminPage.keyboard.press("Enter");

        await expect(menu).toBeHidden();

        const toggleById = adminPage.locator(`button[aria-controls="${menuId}"]`);

        await expect(toggleById).toBeFocused();
        await expect(toggleById).toContainText("text");
    });

    test("datagrid custom filter dropdown selects an option from the keyboard", async ({ adminPage }) => {
        await adminPage.goto("admin/settings/users");
        await adminPage.getByTestId("datagrid.filters.toggle").click();

        const selects = adminPage.getByRole("button", { name: /^\s*Select\b/ });

        await expect(selects).toHaveCount(2);

        const statusSelect = selects.nth(1);

        await statusSelect.focus();
        await adminPage.keyboard.press("Enter");
        await expect(statusSelect).toHaveAttribute("aria-expanded", "true");

        const menuId = await statusSelect.getAttribute("aria-controls");

        expect(menuId).toBeTruthy();

        const menu = adminPage.locator(`[id="${menuId}"]`);

        await expect(menu).toBeVisible();
        await expect(menu).toHaveAttribute("role", "menu");

        const items = menu.getByRole("menuitem");

        await expect(items).toHaveCount(2);
        await expect(items.nth(0)).toBeFocused();

        await adminPage.keyboard.press("ArrowDown");
        await expect(items.nth(1)).toBeFocused();
        await adminPage.keyboard.press("Space");

        await expect(menu).toBeHidden();
        await expect(statusSelect).toBeFocused();
    });

    test("live sr-only inputs take keyboard focus and ring their paired label", async ({
        adminPage,
    }) => {
        await adminPage.goto("admin/settings/attributes/create");

        const toggle = adminPage.locator("input#quick_add");

        await expect(toggle).toHaveAttribute("class", /peer sr-only/);

        const toggleLabel = adminPage.getByTestId("form.toggle.quick_add");

        await expect(toggleLabel).toBeVisible();

        await toggle.focus();
        await adminPage.keyboard.press("Tab");
        await adminPage.keyboard.press("Shift+Tab");

        await expect(toggle).toBeFocused();
        await expect.poll(() => toggle.evaluate((el) => el.matches(":focus-visible"))).toBe(true);

        const ring = await toggleLabel.evaluate((el) => {
            const styles = getComputedStyle(el);

            return { outlineStyle: styles.outlineStyle, outlineWidth: styles.outlineWidth, boxShadow: styles.boxShadow };
        });

        expect(ring.outlineStyle).not.toBe("none");
        expect(ring.outlineWidth).not.toBe("0px");
        expect(ring.boxShadow).not.toBe("none");

        await adminPage.goto("admin/settings/users");

        await expect(adminPage.getByTestId("datagrid.row").first()).toBeVisible();

        const selectAll = adminPage.locator("#mass_action_select_all_records").first();

        await expect(selectAll).toBeVisible();
        await selectAll.focus();
        await adminPage.keyboard.press("Tab");
        await adminPage.keyboard.press("Shift+Tab");

        await expect(selectAll).toBeFocused();
        await expect.poll(() => selectAll.evaluate((el) => el.matches(":focus-visible"))).toBe(true);

        const indicator = adminPage.getByTestId("datagrid.select-all").first();

        const indicatorRing = await indicator.evaluate((el) => {
            const styles = getComputedStyle(el);

            return { outlineStyle: styles.outlineStyle, outlineWidth: styles.outlineWidth, boxShadow: styles.boxShadow };
        });

        expect(indicatorRing.outlineStyle).not.toBe("none");
        expect(indicatorRing.outlineWidth).not.toBe("0px");
        expect(indicatorRing.boxShadow).not.toBe("none");
    });
});
