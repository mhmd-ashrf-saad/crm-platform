import { Browser, BrowserContext, Page } from "@playwright/test";

import { ADMIN_EMAIL, ADMIN_PASSWORD } from "../fixtures/env";
import { AdminPage } from "../pages/AdminPage";
import { csrfHeaders } from "./acl";

export type SeedProductInput = {
    name: string;
    price: number;
    quantity: number;
};

export type SeedLeadInput = {
    title: string;
    stageId?: number;
    value?: number;
    person?: { name: string; email: string };
    product?: { id: number; name: string; price: number; quantity: number };
};

/**
 * Creates records through the admin endpoints for specs whose assertions need rows or report
 * values. A fresh install has no demo data, and a populated database only adds rows beside these,
 * so a spec seeds what it asserts instead of assuming either dataset.
 */
export class AdminSeeder {
    private ids?: { sourceId: number; typeId: number; userId: number };

    private stages?: { pipelineId: number; byCode: Record<string, number> };

    private constructor(
        private readonly context: BrowserContext,
        private readonly page: Page
    ) {}

    static async create(browser: Browser, baseURL: string | undefined): Promise<AdminSeeder> {
        const context = await browser.newContext({ baseURL });
        const page = await context.newPage();

        await new AdminPage(page).adminLogin(ADMIN_EMAIL, ADMIN_PASSWORD);
        await page.waitForURL((url) => ! String(url).includes("/admin/login"));

        return new AdminSeeder(context, page);
    }

    async close(): Promise<void> {
        try {
            await this.context.close();
        } catch {
            // The context is going away regardless; a cleanup failure is not a test failure.
        }
    }

    private async post(path: string, form: Record<string, string>): Promise<Record<string, any>> {
        const response = await this.context.request.post(path, {
            form,
            headers: {
                ...(await csrfHeaders(this.context)),
                Accept: "application/json",
            },
            failOnStatusCode: false,
        });

        const body = await response.text();

        if (! response.ok()) {
            throw new Error(`Seed request ${path} failed with ${response.status()}: ${body.slice(0, 500)}`);
        }

        const payload = JSON.parse(body);

        return payload.data ?? payload;
    }

    /**
     * The lead form's selects carry the ids of the installed source, type and owner rows; reading
     * them keeps the seed valid on an install whose ids are not the defaults.
     */
    private async formIds(): Promise<{ sourceId: number; typeId: number; userId: number }> {
        if (this.ids) {
            return this.ids;
        }

        await this.page.goto("admin/leads/create");

        const resolved = await this.page.evaluate(() => {
            const firstValue = (name: string): number | null => {
                const select = document.querySelector<HTMLSelectElement>(`select[name="${ name }"]`);
                const option = select ? [...select.options].find((candidate) => candidate.value !== "") : undefined;

                return option ? Number(option.value) : null;
            };

            return {
                sourceId: firstValue("lead_source_id"),
                typeId: firstValue("lead_type_id"),
                userId: firstValue("user_id"),
            };
        });

        if (resolved.sourceId === null || resolved.typeId === null || resolved.userId === null) {
            throw new Error("Could not resolve the lead form's source, type or owner options");
        }

        this.ids = {
            sourceId: resolved.sourceId,
            typeId: resolved.typeId,
            userId: resolved.userId,
        };

        return this.ids;
    }

    private async pipelineStages(): Promise<{ pipelineId: number; byCode: Record<string, number> }> {
        if (this.stages) {
            return this.stages;
        }

        const response = await this.context.request.get("admin/leads/get", {
            headers: {
                "X-Requested-With": "XMLHttpRequest",
                Accept: "application/json",
            },
            failOnStatusCode: false,
        });

        if (! response.ok()) {
            throw new Error(`Could not read the lead pipeline stages: ${response.status()}`);
        }

        const stages = await response.json();
        const byCode: Record<string, number> = {};
        let pipelineId = 0;

        for (const stage of Object.values(stages) as Array<Record<string, any>>) {
            byCode[String(stage.code)] = Number(stage.id);
            pipelineId = pipelineId || Number(stage.lead_pipeline_id);
        }

        this.stages = { pipelineId, byCode };

        return this.stages;
    }

    async stageId(code: string): Promise<number> {
        const { byCode } = await this.pipelineStages();
        const id = byCode[code];

        if (! id) {
            throw new Error(`The default pipeline has no stage coded "${ code }"; found: ${Object.keys(byCode).join(", ")}`);
        }

        return id;
    }

    async createProduct(input: SeedProductInput): Promise<{ id: number; name: string }> {
        const data = await this.post("admin/products/create", {
            name: input.name,
            description: "seeded for the dashboard widget spec",
            sku: `E2E-${ Date.now() }-${ Math.floor(Math.random() * 100000) }`,
            price: String(input.price),
            quantity: String(input.quantity),
        });

        return { id: Number(data.id), name: input.name };
    }

    async createLead(input: SeedLeadInput): Promise<{ id: number; title: string }> {
        const ids = await this.formIds();
        const { pipelineId, byCode } = await this.pipelineStages();
        const stageId = input.stageId ?? byCode.new;

        if (! stageId) {
            throw new Error("The default pipeline has no stage to place the seeded lead in");
        }

        const form: Record<string, string> = {
            title: input.title,
            description: "seeded for the e2e spec",
            lead_value: String(input.value ?? 1000),
            lead_source_id: String(ids.sourceId),
            lead_type_id: String(ids.typeId),
            lead_pipeline_id: String(pipelineId),
            lead_pipeline_stage_id: String(stageId),
            user_id: String(ids.userId),
            expected_close_date: "2027-01-01",
        };

        if (input.person) {
            form["person[name]"] = input.person.name;
            form["person[emails][0][value]"] = input.person.email;
            form["person[emails][0][label]"] = "work";
        }

        if (input.product) {
            form["products[0][product_id]"] = String(input.product.id);
            form["products[0][name]"] = input.product.name;
            form["products[0][price]"] = String(input.product.price);
            form["products[0][quantity]"] = String(input.product.quantity);
        }

        const data = await this.post("admin/leads/create", form);

        return { id: Number(data.id), title: input.title };
    }
}
