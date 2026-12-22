import { Page, expect } from "@playwright/test";
import CoreLocators from "../locator/CoreLocators";
import {
    generateDescription,
    generateEmail,
    generateFullName,
    generateName,
    generatePhoneNumber,
    generateRandomNumericString,
    generateSKU,
} from "../utils/faker";

export type QuickAddTab = "Lead" | "Person" | "Organization" | "Product" | "Email";

export type QuickAddLeadData = {
    title: string;
    description: string;
};

export type QuickAddPersonData = {
    name: string;
    email: string;
    contactNumber: string;
};

export type QuickAddOrganizationData = {
    name: string;
};

export type QuickAddProductData = {
    name: string;
    description: string;
    sku: string;
    quantity: string;
    price: string;
};

export type QuickAddMailData = {
    replyTo: string;
    subject: string;
    body: string;
};

export const quickAddLeadData: QuickAddLeadData = {
    title: generateName(),
    description: generateDescription(),
};

export const quickAddPersonData: QuickAddPersonData = {
    name: generateFullName(),
    email: generateEmail(),
    contactNumber: generatePhoneNumber(),
};

export const quickAddOrganizationData: QuickAddOrganizationData = {
    name: generateName() + " Inc",
};

export const quickAddProductData: QuickAddProductData = {
    name: "Product " + generateName(),
    description: generateDescription(),
    sku: generateSKU(),
    quantity: generateRandomNumericString(2, 10, 50),
    price: generateRandomNumericString(3, 100, 500),
};

export const quickAddMailData: QuickAddMailData = {
    replyTo: generateEmail(),
    subject: generateName(),
    body: generateDescription().slice(0, 50),
};

export class QuickAddPage extends CoreLocators {
    readonly page: Page;

    constructor(page: Page) {
        super(page);
        this.page = page;
    }

    async openQuickAddModal() {
        await this.page.goto("admin/dashboard");
        await this.quickAddTrigger.waitFor({ state: "visible" });
        await this.quickAddTrigger.click();
        await expect(this.quickAddModalTitle).toBeVisible();
    }

    async selectQuickAddTab(tabLabel: QuickAddTab) {
        await this.quickAddTab(tabLabel).click();
    }

    async submitQuickAdd() {
        await this.quickAddSaveButton.click();
    }

    /**
     * Every quick add tab exposed by the seeded admin role must be reachable.
     */
    async verifyQuickAddTabs(tabs: QuickAddTab[]) {
        await this.openQuickAddModal();

        for (const tab of tabs) {
            await expect(this.quickAddTab(tab)).toBeVisible();
        }
    }

    async createLead(leadData: QuickAddLeadData) {
        await this.openQuickAddModal();
        await this.selectQuickAddTab("Lead");

        await this.quickAddLeadTitleInput.fill(leadData.title);
        await this.quickAddLeadDescriptionTextarea.fill(leadData.description);

        await this.submitQuickAdd();

        await expect(this.quickAddLeadSuccessMsg).toBeVisible();

        await this.page.goto("admin/leads");
        await this.searchInput.fill(leadData.title);
        await this.page.keyboard.press("Enter");
        await expect(this.page.getByTestId("record-board.card").first()).toContainText(leadData.title);
    }

    async createPerson(personData: QuickAddPersonData) {
        await this.openQuickAddModal();
        await this.selectQuickAddTab("Person");

        await this.quickAddPersonNameInput.fill(personData.name);
        await this.quickAddPersonEmailInput.fill(personData.email);
        await this.quickAddPersonContactInput.fill(personData.contactNumber);

        await this.submitQuickAdd();

        await expect(this.quickAddPersonSuccessMsg).toBeVisible();

        await this.page.goto("admin/contacts/persons");
        await this.searchByName(personData.name);
        await expect(this.page.getByTestId("datagrid.row").first()).toContainText(personData.name);
    }

    async createOrganization(organizationData: QuickAddOrganizationData) {
        await this.openQuickAddModal();
        await this.selectQuickAddTab("Organization");

        await this.quickAddOrgNameInput.fill(organizationData.name);

        await this.submitQuickAdd();

        await expect(this.quickAddOrgSuccessMsg).toBeVisible();

        await this.page.goto("admin/contacts/organizations");
        await this.searchByName(organizationData.name);
        await expect(this.page.getByTestId("datagrid.row").first()).toContainText(organizationData.name);
    }

    async createProduct(productData: QuickAddProductData) {
        await this.openQuickAddModal();
        await this.selectQuickAddTab("Product");

        await this.quickAddProductNameInput.fill(productData.name);
        await this.quickAddProductDescriptionTextarea.fill(productData.description);
        await this.quickAddProductSkuInput.fill(productData.sku);
        await this.quickAddProductQuantityInput.fill(productData.quantity);
        await this.quickAddProductPriceInput.fill(productData.price);

        await this.submitQuickAdd();

        await expect(this.quickAddProductSuccessMsg).toBeVisible();

        await this.page.goto("admin/products");
        await this.searchByName(productData.name);
        await expect(this.page.getByTestId("datagrid.row").first()).toContainText(productData.name);
    }

    async createMail(mailData: QuickAddMailData) {
        await this.openQuickAddModal();
        await this.selectQuickAddTab("Email");

        await this.quickAddMailReplyToInput.fill(mailData.replyTo);
        await this.quickAddMailReplyToInput.press("Enter");

        await this.quickAddMailSubjectInput.fill(mailData.subject);

        /**
         * The body is required, and it lives in TinyMCE rather than in a form field: the editor copies
         * its own content into the field the form submits, and it only does that for content it saw
         * arrive. Assigning the text to the iframe's document (`fill()`) is not enough — the frame
         * showed the text while the submitted field stayed empty, so saving answered "The Message
         * field is required" with the body still on screen. Measured in both `APP_DEBUG` states, so it
         * is the editor disagreeing with its own document, not a debug build being slow.
         *
         * Typing is what `utils/tinymce.ts` and `AdminFixtures.fillInTinymce` already do for this
         * reason: real key events are what the editor listens to.
         */
        const editorBody = this.quickAddMailEditorFrame.locator("body");

        await editorBody.waitFor({ state: "visible" });

        await editorBody.click();
        await editorBody.pressSequentially(mailData.body);

        await expect(editorBody).toContainText(mailData.body);

        await this.submitQuickAdd();

        await expect(this.quickAddMailSuccessMsg).toBeVisible();
    }

    /**
     * Validation errors must keep the modal mounted instead of closing it.
     */
    async submitEmptyForm(tabLabel: QuickAddTab) {
        await this.openQuickAddModal();
        await this.selectQuickAddTab(tabLabel);

        await this.submitQuickAdd();

        await expect(this.quickAddModalTitle).toBeVisible();
    }
}
