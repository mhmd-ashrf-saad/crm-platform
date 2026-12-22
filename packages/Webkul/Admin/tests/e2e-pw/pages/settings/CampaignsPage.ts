import { Page, Locator, expect } from '@playwright/test';
import { generateFullName, generateLastName, generateRandomNumericString } from '../../utils/faker';
import { SettingsPage } from '../SettingsPage';
import { eventdata, EventData } from './EventsPage';

export type CampaignData = {
    name: string;
    subject: string;
    emailTemplateId: string;
    event: EventData;
    active: number;
}
export const campaignData: CampaignData = {
    name: generateFullName(),
    subject: generateLastName(),
    emailTemplateId: generateRandomNumericString(),
    event: eventdata,
    active: 1,
}

export class CampaignsPage extends SettingsPage {
    readonly page: Page;

    // Campaign locators
    readonly createCampaignButton: Locator;
    readonly campaignNameInput: Locator;
    readonly campaignSubjectInput: Locator;
    readonly emailTemplateDropdown: Locator;
    readonly eventDropdown: Locator;
    readonly activeToggle: Locator;
    readonly saveCampaignButton: Locator;
    readonly firstCampaignEditButton: Locator;
    readonly firstCampaignDeleteButton: Locator;
    readonly confirmDeleteButton: Locator;
    readonly successCreatedMessage: Locator;
    readonly successUpdatedMessage: Locator;
    readonly successDeletedMessage: Locator;

    constructor(page: Page) {
        super(page);
        this.page = page;

        /**
         * `Create Campaign` — the listing's header button.
         *
         * It read "Create Campaigns" while the copy called the section "Campaigns"; the create
         * button is now named for the one thing it makes, matching every other listing in settings.
         */
        this.createCampaignButton = page.getByRole('button', { name: 'Create Campaign' })
        this.campaignNameInput = page.locator('input[name="name"]');
        this.campaignSubjectInput = page.getByRole('textbox', { name: 'Subject *' });
        this.emailTemplateDropdown = page.locator('#marketing_template_id');
        this.eventDropdown = page.getByLabel('Event');
        this.activeToggle = page.getByTestId("form.toggle.status");
        /**
         * `Save Campaign`, not `Save Activity`.
         *
         * The dialog used to borrow the activity form's caption — the campaigns view had no
         * `save-btn` key of its own, so a button reading "Save Activity" submitted a campaign —
         * and it now owns one: `admin::app.settings.marketing.campaigns.index.create.save-btn`.
         * The same button saves the edit dialog, because both read that one key.
         *
         * The activity form's own `Save Activity` locator (`CoreLocators.saveActivityButton`) is
         * untouched, and still correct for the form it belongs to.
         */
        this.saveCampaignButton = page.getByRole('button', { name: 'Save Campaign' });

        this.firstCampaignEditButton = page.getByTestId("datagrid.action.edit").first();
        this.firstCampaignDeleteButton = page.getByTestId("datagrid.action.delete").first();
        this.confirmDeleteButton = page.getByRole('button', { name: 'Agree', exact: true });

        this.successCreatedMessage = this.flash(/(created) successfully\./).first();
        this.successUpdatedMessage = this.flash(/(updated) successfully\./).first();
        this.successDeletedMessage = this.flash(/(deleted) successfully\./).first();
    }

    async gotoCampaigns() {
        await this.page.goto("admin/settings/marketing/campaigns");
    }

    /**
     * Pick the first option each dropdown actually offers.
     *
     * Both selects are filled over XHR after the modal opens, so the options have to be waited for
     * rather than assumed. Choosing by a fixed value or label is what made these tests fail:
     * `value: "1"` named an email template that does not exist on an installation where template
     * id 1 was deleted (the ids here start at 2), and the event label only exists when the create
     * test has just made that event, so the update test never found it. Picking by index uses
     * whatever the install has.
     */
    private async selectFirstOption(dropdown: Locator) {
        await expect(dropdown.locator('option')).not.toHaveCount(0);

        await dropdown.selectOption({ index: 0 });
    }

    async createCampaign(data: CampaignData) {
        await this.createCampaignButton.click();
        await this.campaignNameInput.fill(data.name);
        await this.campaignSubjectInput.fill(data.subject);
        await this.campaignSubjectInput.click(); // For validation if needed
        await this.campaignSubjectInput.fill(data.subject);

        await this.selectFirstOption(this.eventDropdown);
        await this.selectFirstOption(this.emailTemplateDropdown);


        if (data.active) {
            // Only toggle if not already active, this might require check logic per app specifics
            await this.activeToggle.click();
        }

        await this.saveCampaignButton.click();
        await expect(this.successCreatedMessage).toBeVisible();
        await this.searchByName(data.name);
        await expect(this.page.getByTestId("datagrid.row").first()).toContainText(data.name);
    }

    async editCampaign(data: CampaignData) {
        await this.firstCampaignEditButton.click();
        await this.campaignNameInput.fill(data.name);
        await this.campaignSubjectInput.fill(data.subject);
        await this.campaignSubjectInput.click(); // For validation if needed
        await this.campaignSubjectInput.fill(data.subject);

        await this.selectFirstOption(this.eventDropdown);
        await this.selectFirstOption(this.emailTemplateDropdown);


        if (data.active) {
            // Only toggle if not already active, this might require check logic per app specifics
            await this.activeToggle.click();
        }

        await this.saveCampaignButton.click();
        await expect(this.successUpdatedMessage).toBeVisible();
        await this.searchInputExact.fill(data.name);
        await this.page.keyboard.press('Enter');
        await expect(this.page.getByTestId("datagrid.row").first()).toContainText(data.name);
    }

    async deleteCampaign() {
        await this.firstCampaignDeleteButton.click();
        await this.confirmDeleteButton.click();
        await expect(this.successDeletedMessage).toBeVisible();
    }
}
