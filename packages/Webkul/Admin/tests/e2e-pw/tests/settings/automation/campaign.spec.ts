import { expect, test } from "../../../fixtures/AdminFixtures";
import { generateCampaignName, generateDate, generateDescription, generateFullName } from "../../../utils/faker";
import { flashOf } from "../../../utils/flash";

test.describe("campaign management", () => {
   test("should create a event for campaign", async ({ adminPage }) => {
        /**
         * Reaching to the events listing page.
         */
        await adminPage.goto("admin/settings/marketing/events");

        /**
         * Opening create event form in modal.
         */
        await adminPage.getByRole("button", { name: "Create Event" }).click();

        /**
         * Filling the form with event details.
         */
        await adminPage
            .locator('input[name="name"]')
            .fill(generateFullName());
        await adminPage
            .locator('textarea[name="description"]')
            .fill(generateDescription());
        await adminPage
            .locator('input[name="date"]')
            .fill(generateDate());
        await adminPage.getByRole('textbox', { name: 'Date *' }).press('Enter');

        /**
         * Save event and close the modal.
         */
         await adminPage.getByRole('button', { name: 'Save Event' }).click();

        await expect(flashOf(adminPage, "Event created successfully.")).toBeVisible();
    });
    test("should create a campaign", async ({ adminPage }) => {
        /* Navigate to the campaigns listing page */
        await adminPage.goto("admin/settings/marketing/campaigns");

        /* Click the 'Create Campaign' button to open the form modal */
        await adminPage.getByRole("button", { name: "Create Campaign" }).click();

        /* Fill in the campaign details */
        await adminPage.locator('input[name="name"]').fill("Test Campaign"); // Campaign name
        await adminPage.getByRole('textbox', { name: 'Subject *' }).fill(generateCampaignName()); // First subject fill
        await adminPage.getByRole('textbox', { name: 'Subject *' }).click(); // Trigger validation (if needed)
        await adminPage.getByRole('textbox', { name: 'Subject *' }).fill(generateCampaignName()); // Second subject fill with description

        /**
         * Select the first email template the dropdown actually offers.
         *
         * Selecting by the hardcoded value "1" waited for an option that does not exist on an
         * installation where template id 1 has been deleted — the ids here start at 2 — so the
         * action retried until the test timed out. Picking by index uses whatever the install has.
         */
        await adminPage.getByLabel('Email Template').click();
        await expect(
            adminPage.locator('select#marketing_template_id option')
        ).not.toHaveCount(0);
        await adminPage.selectOption('select#marketing_template_id', { index: 0 });

        /* Select an event from the dropdown */
        await adminPage.getByLabel('Event').click();
        await adminPage.selectOption('select#marketing_event_id', { index: 0 });

        /* Toggle the active status */
        await adminPage.getByTestId("form.toggle.status").click();

        /* Submit the form and create the campaign */
        await adminPage.getByRole('button', { name: 'Save Campaign' }).click();

        /* Assert the success message */
        await expect(flashOf(adminPage, "Campaign created successfully.")).toBeVisible();
    });

    test("should edit a campaign", async ({ adminPage }) => {
        /* Navigate to the campaigns listing page */
        await adminPage.goto("admin/settings/marketing/campaigns");

        /* Click the edit icon/button for the first campaign */
        await adminPage.getByTestId("datagrid.action.edit").first().click();

        /* Update campaign name */
        await adminPage.locator('input[name="name"]').fill("Updated Campaign Name");

        /* Update subject field */
        await adminPage.getByRole('textbox', { name: 'Subject *' }).fill("Updated Subject Name.");
        await adminPage.getByRole('textbox', { name: 'Subject *' }).click();
        await adminPage.getByRole('textbox', { name: 'Subject *' }).fill('subject');

        /* Update the email template — by index, for the reason given in the create test. */
        await adminPage.getByLabel('Email Template').click();
        await expect(
            adminPage.locator('select#marketing_template_id option')
        ).not.toHaveCount(0);
        await adminPage.selectOption('select#marketing_template_id', { index: 0 });

        /* Update the associated event */
        await adminPage.getByLabel('Event').click();
        await adminPage.selectOption('select#marketing_event_id', { index: 0 });

        /* Toggle the active status */
        await adminPage.getByTestId("form.toggle.status").click();

        /* Save changes — the campaign dialog captions its submit button `Save Campaign`, unlike
           the activity form's `Save Activity`. */
        await adminPage.getByRole('button', { name: 'Save Campaign' }).click();

        /* Assert the update success message */
        await expect(flashOf(adminPage, "Campaign updated successfully.")).toBeVisible();

    });
    test("should delete a campaign", async ({ adminPage }) => {
        /* Navigate to the campaigns listing page */
        await adminPage.goto("admin/settings/marketing/campaigns");

        /* Click the delete icon/button for the first campaign */
        await adminPage.getByTestId("datagrid.action.delete").first().click();

        /* Confirm the deletion */
        await adminPage.getByRole('button', { name: 'Agree', exact: true }).click();

        /* Assert the deletion success message */
        await expect(flashOf(adminPage, "Campaign deleted successfully.")).toBeVisible();
    }); 

});
