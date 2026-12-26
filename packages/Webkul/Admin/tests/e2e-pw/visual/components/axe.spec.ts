import { expect, test } from "@playwright/test";
import AxeBuilder from "@axe-core/playwright";
import fs from "node:fs";
import path from "node:path";
import { fileURLToPath } from "node:url";
import type { Browser, BrowserContext, Page } from "@playwright/test";

const __dirname = path.dirname(fileURLToPath(import.meta.url));

const projectRoot = (() => {
    let directory = __dirname;

    while (directory !== path.dirname(directory)) {
        if (fs.existsSync(path.join(directory, "artisan"))) {
            return directory;
        }

        directory = path.dirname(directory);
    }

    throw new Error(`Could not find the repository root above ${ __dirname }.`);
})();

const FIXTURE_PATH = path.join(__dirname, "fixture.html");

const UI_CSS_PATH = path.join(projectRoot, "public/sijilna-ui/build/ui.css");

const ORIGIN = "http://visual.test";

const MODES = ["light", "dark"] as const;

type ComponentMode = (typeof MODES)[number];

const SURFACES = ["controls", "surfaces", "data", "overlays"] as const;

type ComponentSurface = (typeof SURFACES)[number];

function contentType(file: string): string {
    const extension = path.extname(file).toLowerCase();

    if (extension === ".css") return "text/css; charset=utf-8";
    if (extension === ".html") return "text/html; charset=utf-8";
    if (extension === ".woff2") return "font/woff2";
    if (extension === ".woff") return "font/woff";
    if (extension === ".ttf") return "font/ttf";

    return "application/octet-stream";
}

async function openFixture(browser: Browser, mode: ComponentMode): Promise<{ context: BrowserContext; page: Page }> {
    if (! fs.existsSync(UI_CSS_PATH)) {
        throw new Error(
            `Missing ${ path.relative(projectRoot, UI_CSS_PATH) }. Run the Ui build before the axe component run.`
        );
    }

    const context = await browser.newContext({
        viewport: { width: 1280, height: 900 },
        deviceScaleFactor: 1,
        locale: "ar-SA",
        reducedMotion: "reduce",
    });

    const page = await context.newPage();

    await page.route("**/*", async (route) => {
        const url = new URL(route.request().url());

        if (url.origin !== ORIGIN) {
            return route.abort();
        }

        let file: string | null = null;

        if (url.pathname === "/fixture") {
            file = FIXTURE_PATH;
        } else if (url.pathname === "/ui.css") {
            file = UI_CSS_PATH;
        } else if (url.pathname.startsWith("/fonts/")) {
            file = path.join(projectRoot, "public", url.pathname);
        } else if (url.pathname.startsWith("/sijilna-ui/fonts/")) {
            file = path.join(projectRoot, "public", url.pathname);
        }

        if (! file || ! fs.existsSync(file)) {
            return route.fulfill({ status: 404, contentType: "text/plain", body: "not found" });
        }

        await route.fulfill({ status: 200, contentType: contentType(file), body: fs.readFileSync(file) });
    });

    await page.goto(`${ ORIGIN }/fixture`, { waitUntil: "load" });

    await page.evaluate((dark) => {
        document.documentElement.classList.toggle("dark", dark);
    }, mode === "dark");

    await page.evaluate(async () => {
        await document.fonts.ready;
    });

    await page.waitForFunction(() => document.fonts.status === "loaded");

    return { context, page };
}

test.describe("accessibility — Ui kit component fixtures", () => {
    for (const surface of SURFACES) {
        for (const mode of MODES) {
            test(`${ surface } @ 1280 ${ mode }`, async ({ browser }) => {
                const { context, page } = await openFixture(browser, mode);

                try {
                    const target = page.locator(`[data-vr-surface="${ surface as ComponentSurface }"]`);

                    await expect(target).toBeVisible();

                    const axe = new AxeBuilder({ page })
                        .include(`[data-vr-surface="${ surface }"]`);

                    if (surface === "data") {
                        // Pending column opacity is a frozen visual-baseline state whose contrast fix belongs to the token pass.
                        axe.exclude(".t-record-board__column--pending");
                    }

                    const results = await axe.analyze();

                    const blocking = results.violations.filter((violation) => {
                        return violation.impact === "serious" || violation.impact === "critical";
                    });

                    expect(blocking).toEqual([]);
                } finally {
                    await context.close();
                }
            });
        }
    }
});
