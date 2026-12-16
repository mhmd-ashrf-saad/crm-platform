import { Page, Locator, expect } from "@playwright/test";
import CoreLocators from "../locator/CoreLocators";

export class AdminPage extends CoreLocators {
    readonly page: Page;
    readonly emailInput: Locator;
    readonly passwordInput: Locator;
    readonly signInButton: Locator;
    readonly megaSearchInput: Locator;
    readonly profileButton: Locator;
    readonly signOutLink: Locator;

    constructor(page: Page) {
        super(page)
        this.page = page;

        /**
         * The login controls are found by what they do, not by what they say.
         *
         * Everything visible on this page is translated: `sessions/login.blade.php` fills both
         * placeholders and the submit button's text and `aria-label` from `admin::app.users.login.*`,
         * so `getByPlaceholder("Email Address")` and `getByRole("button", { name: "Sign In" })` only
         * match an English interface. On an Arabic-first checkout nothing matched, and since every
         * spec reaches the panel through this one method, the whole suite was blocked at sign-in.
         *
         * The field names are the stable part: they are the contract with
         * `SessionController`/`LoginRequest`, which read `email` and `password` off the request, so
         * they cannot be renamed without breaking authentication itself. `type="email"` is added to
         * the email selector because the Blade hardcodes it; the password's `type` is deliberately
         * *not* pinned, because the eye toggle flips it between `password` and `text`.
         *
         * The submit button carries no `type` attribute (so it is a submit button), and its
         * `primary-button` class is the design system's, not a translation. `v-form` covers the
         * window between the document arriving and Vue mounting that wrapper as a real `<form>`.
         */
        this.emailInput = page.locator('input[name="email"][type="email"]');
        this.passwordInput = page.locator('input[name="password"]');
        this.signInButton = page.locator('form button.primary-button, v-form button.primary-button').first();

        this.megaSearchInput = page.getByPlaceholder("Mega Search").first();

        /**
         * The profile toggle is the button of the one header dropdown that holds the sign-out
         * link, so it is located through that dropdown instead of by position.
         *
         * The old selector — `header button.h-9.w-9.rounded-full` with `.last()` — also matched
         * the quick-creation button, which carries the identical `h-9 w-9 rounded-full` classes
         * and is rendered twice in the header (a desktop copy and a mobile copy): `.last()`
         * named the profile button by DOM order alone, and a click landing on the sibling left
         * the profile menu shut (crm-0dy). Anchoring on the dropdown that contains the logout
         * `href` names the toggle by what it opens, in either locale, and matches nothing until
         * Vue has mounted the dropdown into the page.
         */
        this.profileButton = page
            .locator("header div.relative", { has: page.locator('a[href$="/admin/logout"]') })
            .locator("button")
            .first();

        /**
         * Sign-out is matched on its `href`, not its text.
         *
         * `components/layouts/header/index.blade.php` renders it as an anchor whose label is
         * `@lang('admin::app.layouts.sign-out')` — `Sign Out` in English, `تسجيل الخروج` in Arabic —
         * pointing at `admin.session.destroy`, which is a route name and cannot be translated. The
         * suffix form keeps working whether the app is served from `/` or a subdirectory.
         */
        this.signOutLink = page.locator('a[href$="/admin/logout"]').first();
    }



    async adminLogin(email: string, password: string) {
        await this.page.goto('admin/login');
        await this.emailInput.fill(email);
        await this.passwordInput.fill(password);
        await this.signInButton.click();
    }

    async verifyLogin() {
        await expect(this.megaSearchInput).toBeVisible();
    }

    /**
     * Open the profile menu and prove it opened before anything clicks inside it.
     *
     * A click on the toggle is not proof of opening: the toggle handler is Vue's, so a click
     * dispatched before mount — the hydration gate in `fixtures/AdminFixtures.ts` gives up
     * revealing the page after ~30s on a slow runner — or onto a node Vue then replaces is
     * swallowed and leaves the menu shut, which is how the logout case timed out waiting for a
     * Sign Out link that never appeared (crm-0dy). Opening is therefore asserted on the menu's
     * own link becoming visible, and the click retried a bounded number of times; a further
     * click only follows a shown-to-have-had-no-effect attempt, so it cannot toggle an open
     * menu shut past the assertion.
     */
    async openProfileMenu() {
        let lastError: unknown;

        for (let attempt = 1; attempt <= 3; attempt++) {
            await this.profileButton.click();

            try {
                await expect(this.signOutLink).toBeVisible({ timeout: 3000 });
                return;
            } catch (error) {
                lastError = error;
            }
        }

        throw lastError;
    }

    async adminLogout() {
        await this.openProfileMenu();
        await this.signOutLink.click();

    }

    async verifyLogout() {
        await expect(this.passwordInput.first()).toBeVisible();
    }
}
