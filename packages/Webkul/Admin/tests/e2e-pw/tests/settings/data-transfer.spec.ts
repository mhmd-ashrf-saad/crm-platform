import fs from "fs";
import path from "path";
import { fileURLToPath } from "url";
import type { Page } from "@playwright/test";
import { expect, test } from "../../fixtures/AdminFixtures";
import { DataTransferPage } from "../../pages/settings/DataTransferPage";
import OrganizationPage, { buildOrganizationData } from "../../pages/OrganizationPage";
import PersonsPage, { buildPersonData } from "../../pages/PersonsPage";
import { ProductPage, buildProductData } from "../../pages/ProductPage";

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);

const csvFileName = {
    leads: 'leads.csv',
    updatedLeads: 'leads_updated.csv',
    persons: 'persons.csv',
    updatedPersons: 'persons_updated.csv',
    products: 'products.csv',
    updatedProducts: 'products_updated.csv',
}

const csvPath = (name: string) => path.resolve(__dirname, `../../data/data-transfer/${name}`);

/**
 * A copy of a CSV fixture in this test's own output directory.
 *
 * The imports rewrite `person_id`, `organization_id` and `product` in the file they upload, so
 * editing the tracked fixture left the checkout dirty after every run and let one case's
 * rewritten ids leak into the next. Playwright's per-test output directory already exists and is
 * outside the working tree.
 */
function testCsv(name: string): string {
    const destination = test.info().outputPath(name);
    fs.mkdirSync(path.dirname(destination), { recursive: true });
    fs.copyFileSync(csvPath(name), destination);
    return destination;
}

/**
 * Create the person a lead CSV's `person_id` column can point at, and answer its row id.
 *
 * Every case that needs one builds its own. The three lead cases used to share a describe-scoped
 * `personId` that only the create case wrote, so a failure there left update and delete pointing at
 * whatever the list happened to contain. Email and contact number are unique in Sijilna, so the
 * instance is built per call rather than reused.
 */
async function importablePerson(adminPage: Page): Promise<string> {
    const person = new PersonsPage(adminPage);

    const data = buildPersonData();

    await person.navigageToPersonsPage();
    await person.createPerson(data);

    return (await adminPage
        .getByTestId("datagrid.row")
        .evaluateAll((rows, name) => rows.find((row) => row.textContent?.includes(name))?.getAttribute("data-row-id") ?? "", data.name)) ?? "";
}

/**
 * Create the organization a person CSV's `organization_id` column can point at, and answer its row id.
 * Same reasoning as `importablePerson`.
 */
async function importableOrganization(adminPage: Page): Promise<string> {
    const organization = new OrganizationPage(adminPage);

    const data = buildOrganizationData();

    await organization.navigateToOrganization();
    await organization.createOrganization(data);

    return (await adminPage
        .getByTestId("datagrid.row")
        .evaluateAll((rows, name) => rows.find((row) => row.textContent?.includes(name))?.getAttribute("data-row-id") ?? "", data.name)) ?? "";
}

/**
 * Create the product a lead CSV product column can point at, and answer its id.
 *
 * The fixture embeds id=19, a demo-data product id. A fresh installation has no products at
 * all, so the lead cases build the product they validate against rather than borrowing one an
 * earlier case in this file happened to import.
 */
async function importableProduct(adminPage: Page): Promise<string> {
    const product = new ProductPage(adminPage);
    const data = buildProductData();

    await product.navigateToProductPage();
    await product.createProductLink.click();
    await product.productForm(data);
    await product.searchProduct(data.name);

    return (await adminPage
        .getByTestId("datagrid.row")
        .evaluateAll((rows, name) => rows.find((row) => row.textContent?.includes(name))?.getAttribute("data-row-id") ?? "", data.name)) ?? "";
}

test.describe("data transfer product management", () => {
    test("verify create import product",async({adminPage})=>{
        const dataTransferPage=new DataTransferPage(adminPage );

        await dataTransferPage.navigateToDataTransfer();
        await dataTransferPage.createImport(testCsv(csvFileName.products),'products');
    }
    )
    test("verify update import product",async({adminPage})=>{
        const dataTransferPage=new DataTransferPage(adminPage );

        /**
         * Its own import: `updateImport` edits the first row of the list, which used to be whatever
         * the create case had left behind.
         */
        await dataTransferPage.navigateToDataTransfer();
        await dataTransferPage.createImport(testCsv(csvFileName.products),'products');

        await dataTransferPage.navigateToDataTransfer();
        await dataTransferPage.updateImport(testCsv(csvFileName.updatedProducts));
        await expect(dataTransferPage.successMessage.first()).toBeVisible();
    }
    )
    test("verify delete import product",async({adminPage})=>{
        const dataTransferPage=new DataTransferPage(adminPage );

        await dataTransferPage.navigateToDataTransfer();
        await dataTransferPage.createImport(testCsv(csvFileName.products),'products');

        await dataTransferPage.navigateToDataTransfer();
        await dataTransferPage.deleteImport();
        await expect(dataTransferPage.successMessage.first()).toBeVisible();
    }
    )
})


test.describe("data transfer lead management", () => {
    /**
     * Point both reference columns of a lead CSV copy at records this run created.
     */
    async function prepareLeadCsv(name: string, adminPage: Page): Promise<string> {
        const csv = testCsv(name);
        const dataTransferPage = new DataTransferPage(adminPage);

        await dataTransferPage.updateCsv(csv, "person_id", await importablePerson(adminPage));
        await dataTransferPage.updateCsvProductId(csv, await importableProduct(adminPage));

        return csv;
    }

    test("verify create import lead",async({adminPage})=>{
        const leadCsv = await prepareLeadCsv(csvFileName.leads, adminPage);
        const dataTransferPage=new DataTransferPage(adminPage );

        await dataTransferPage.navigateToDataTransfer();
        await dataTransferPage.createImport(leadCsv,"leads");
    }
    )
    test("verify update import lead",async({adminPage})=>{
        const leadCsv = await prepareLeadCsv(csvFileName.leads, adminPage);
        const updatedLeadCsv = await prepareLeadCsv(csvFileName.updatedLeads, adminPage);
        const dataTransferPage=new DataTransferPage(adminPage );

        await dataTransferPage.navigateToDataTransfer();
        await dataTransferPage.createImport(leadCsv,"leads");

        await dataTransferPage.navigateToDataTransfer();
        await dataTransferPage.updateImport(updatedLeadCsv);
        await expect(dataTransferPage.successMessage.first()).toBeVisible();
    }
    )
    test("verify delete import lead",async({adminPage})=>{
        const leadCsv = await prepareLeadCsv(csvFileName.leads, adminPage);
        const dataTransferPage=new DataTransferPage(adminPage );

        await dataTransferPage.navigateToDataTransfer();
        await dataTransferPage.createImport(leadCsv,"leads");

        await dataTransferPage.navigateToDataTransfer();
        await dataTransferPage.deleteImport();
        await expect(dataTransferPage.successMessage.first()).toBeVisible();
    }
    )
})

test.describe("data transfer person management", () => {
    /**
     * Point the organization column of a person CSV copy at an organization this run created.
     */
    async function preparePersonCsv(name: string, adminPage: Page): Promise<string> {
        const csv = testCsv(name);
        const dataTransferPage = new DataTransferPage(adminPage);

        await dataTransferPage.updateCsv(csv, "organization_id", await importableOrganization(adminPage));

        return csv;
    }

    test("verify create import person",async({adminPage})=>{
        const personCsv = await preparePersonCsv(csvFileName.persons, adminPage);
        const dataTransferPage=new DataTransferPage(adminPage );

        await dataTransferPage.navigateToDataTransfer();
        await dataTransferPage.createImport(personCsv,"persons");
    }
    )
    test("verify update import person",async({adminPage})=>{
        const personCsv = await preparePersonCsv(csvFileName.persons, adminPage);
        const updatedPersonCsv = await preparePersonCsv(csvFileName.updatedPersons, adminPage);
        const dataTransferPage=new DataTransferPage(adminPage );

        await dataTransferPage.navigateToDataTransfer();
        await dataTransferPage.createImport(personCsv,"persons");

        await dataTransferPage.navigateToDataTransfer();
        await dataTransferPage.updateImport(updatedPersonCsv);
        await expect(dataTransferPage.successMessage.first()).toBeVisible();
    }
    )
    test("verify delete import person",async({adminPage})=>{
        const personCsv = await preparePersonCsv(csvFileName.persons, adminPage);
        const dataTransferPage=new DataTransferPage(adminPage );

        await dataTransferPage.navigateToDataTransfer();
        await dataTransferPage.createImport(personCsv,"persons");

        await dataTransferPage.navigateToDataTransfer();
        await dataTransferPage.deleteImport();
        await expect(dataTransferPage.successMessage.first()).toBeVisible();
    }
    )
})
