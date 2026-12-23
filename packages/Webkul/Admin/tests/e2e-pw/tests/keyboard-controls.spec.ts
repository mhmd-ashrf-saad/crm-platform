import { expect, test } from "../fixtures/AdminFixtures";

import { csrfHeaders } from "../utils/acl";

test.describe("hidden controls keyboard contract", () => {
    const suffix = Date.now();

    test("legacy datagrid row checkboxes are sr-only, focus-ringed and toggle with Space", async ({
        adminPage,
    }) => {
        await adminPage.goto("admin/settings/users");

        await expect(adminPage.getByTestId("datagrid.row").first()).toBeVisible();

        const checkbox = adminPage
            .locator('[data-testid="datagrid.row"] input[id^="mass_action_select_record_"]')
            .first();

        await expect(checkbox).toHaveAttribute("class", /\bpeer sr-only\b/);
        await expect(checkbox).not.toHaveAttribute("class", /\bpeer hidden\b/);
        await expect(checkbox).toHaveAttribute("aria-label", "Select record");
        await expect(checkbox).not.toBeChecked();

        await checkbox.focus();
        await adminPage.keyboard.press("Tab");
        await adminPage.keyboard.press("Shift+Tab");

        await expect(checkbox).toBeFocused();
        await expect.poll(() => checkbox.evaluate((el) => el.matches(":focus-visible"))).toBe(true);

        const ring = await checkbox.evaluate((el) => {
            const indicator = el.nextElementSibling;

            if (! indicator) {
                return null;
            }

            const styles = getComputedStyle(indicator);

            return {
                outlineStyle: styles.outlineStyle,
                outlineWidth: styles.outlineWidth,
                boxShadow: styles.boxShadow,
            };
        });

        expect(ring).not.toBeNull();
        expect(ring?.outlineStyle).not.toBe("none");
        expect(ring?.outlineWidth).not.toBe("0px");
        expect(ring?.boxShadow).not.toBe("none");

        await adminPage.keyboard.press("Space");
        await expect(checkbox).toBeChecked();
        await adminPage.keyboard.press("Space");
        await expect(checkbox).not.toBeChecked();
    });

    test("mass-action clear control is a labeled native button reachable from the keyboard", async ({
        adminPage,
    }) => {
        await adminPage.goto("admin/settings/users");

        await expect(adminPage.getByTestId("datagrid.row").first()).toBeVisible();

        const checkbox = adminPage
            .locator('[data-testid="datagrid.row"] input[id^="mass_action_select_record_"]')
            .first();

        await checkbox.focus();
        await adminPage.keyboard.press("Space");
        await expect(checkbox).toBeChecked();

        const clearSelection = adminPage.getByRole("button", { name: "Clear selection" });

        await expect(clearSelection).toBeVisible();
        await expect(clearSelection).toHaveJSProperty("tagName", "BUTTON");

        await clearSelection.focus();
        await expect(clearSelection).toBeFocused();
        await adminPage.keyboard.press("Space");

        await expect(clearSelection).toHaveCount(0);
        await expect(checkbox).not.toBeChecked();
    });

    test("filter toggle opens the drawer with Enter and Escape returns focus", async ({
        adminPage,
    }) => {
        await adminPage.goto("admin/settings/users");

        const filterTrigger = adminPage.getByTestId("datagrid.filters.toggle");

        await expect(filterTrigger).toBeVisible();
        await expect(filterTrigger).toHaveJSProperty("tagName", "BUTTON");

        await filterTrigger.focus();
        await adminPage.keyboard.press("Enter");

        const drawer = adminPage.locator('[role="dialog"][aria-modal="true"]');

        await expect(drawer).toBeVisible();
        await expect(drawer.getByRole("button").first()).toBeVisible();

        await adminPage.keyboard.press("Escape");

        await expect(drawer).toBeHidden();
        await expect(filterTrigger).toBeFocused();
    });

    test("filter drawer accordion headers are native buttons toggled by keyboard", async ({
        adminPage,
    }) => {
        await adminPage.goto("admin/settings/users");

        const filterTrigger = adminPage.getByTestId("datagrid.filters.toggle");

        await filterTrigger.focus();
        await adminPage.keyboard.press("Enter");

        const drawer = adminPage.locator('[role="dialog"][aria-modal="true"]');

        await expect(drawer).toBeVisible();

        const close = drawer.getByRole("button", { name: "Close" });
        const accordion = drawer.getByRole("button", { name: "Custom Filters" });

        await close.focus();
        await expect(close).toBeFocused();
        await adminPage.keyboard.press("Tab");

        await expect(accordion).toBeVisible();
        await expect(accordion).toHaveJSProperty("tagName", "BUTTON");
        await expect(accordion).toBeFocused();
        await expect(accordion).toHaveAttribute("aria-expanded", "true");

        const controls = await accordion.getAttribute("aria-controls");

        expect(controls).toBeTruthy();
        expect(await drawer.locator(`[id="${controls}"]`).count()).toBe(1);

        await adminPage.keyboard.press("Space");
        await expect(accordion).toHaveAttribute("aria-expanded", "false");

        await adminPage.keyboard.press("Enter");
        await expect(accordion).toHaveAttribute("aria-expanded", "true");
    });

    test("activities is-done checkbox is sr-only, named and focus-ringed", async ({
        adminPage,
    }) => {
        const headers = {
            ...(await csrfHeaders(adminPage.context())),
            Accept: "application/json",
        };

        const response = await adminPage.request.post("admin/activities/create", {
            form: {
                type: "call",
                title: `Kbd call ${suffix}`,
                schedule_from: "2026-12-23 09:00:00",
                schedule_to: "2026-12-23 09:30:00",
            },
            headers,
            failOnStatusCode: false,
        });

        expect(response.ok(), await response.text()).toBeTruthy();

        await adminPage.goto("admin/activities");
        await expect(adminPage.getByTestId("datagrid.row").first()).toBeVisible();

        const checkbox = adminPage.locator('input[name="is_done"]').first();

        await expect(checkbox).toHaveAttribute("class", /\bpeer sr-only\b/);
        await expect(checkbox).not.toHaveAttribute("class", /\bpeer hidden\b/);
        await expect(checkbox).toHaveAttribute("aria-label", "Is Done");

        await checkbox.focus();
        await adminPage.keyboard.press("Tab");
        await adminPage.keyboard.press("Shift+Tab");

        await expect(checkbox).toBeFocused();
        await expect.poll(() => checkbox.evaluate((el) => el.matches(":focus-visible"))).toBe(true);

        const ring = await checkbox.evaluate((el) => {
            const indicator = el.nextElementSibling;

            if (! indicator) {
                return null;
            }

            const styles = getComputedStyle(indicator);

            return {
                outlineStyle: styles.outlineStyle,
                outlineWidth: styles.outlineWidth,
                boxShadow: styles.boxShadow,
            };
        });

        expect(ring).not.toBeNull();
        expect(ring?.outlineStyle).not.toBe("none");
        expect(ring?.outlineWidth).not.toBe("0px");
        expect(ring?.boxShadow).not.toBe("none");
    });
});
