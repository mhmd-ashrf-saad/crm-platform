import { expect, test } from "@playwright/test";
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

export const COMPONENT_WIDTH = 1280;

export const COMPONENT_HEIGHT = 900;

export const COMPONENT_LOCALE = "ar";

const ORIGIN = "http://visual.test";

const MODES = ["light", "dark"] as const;

type ComponentMode = (typeof MODES)[number];

const SURFACES = [
    {
        slug: "controls",
        label: "buttons, fields, badges, avatars and kbd",
    },
    {
        slug: "surfaces",
        label: "card, tag palette and empty state",
    },
    {
        slug: "data",
        label: "datagrid header/rows and record-board column/card",
    },
    {
        slug: "overlays",
        label: "modal and side-panel chrome",
    },
] as const;

type ComponentSurface = (typeof SURFACES)[number]["slug"];

function contentType(file: string): string {
    const extension = path.extname(file).toLowerCase();

    if (extension === ".css") return "text/css; charset=utf-8";
    if (extension === ".html") return "text/html; charset=utf-8";
    if (extension === ".woff2") return "font/woff2";
    if (extension === ".woff") return "font/woff";
    if (extension === ".ttf") return "font/ttf";

    return "application/octet-stream";
}

function assertBuildInputs(): void {
    if (! fs.existsSync(UI_CSS_PATH)) {
        throw new Error(
            `Missing ${ path.relative(projectRoot, UI_CSS_PATH) }. Run \`make assets\` (or the Ui build) before the component visual run.`
        );
    }

    if (! fs.existsSync(FIXTURE_PATH)) {
        throw new Error(`Missing component fixture at ${ FIXTURE_PATH }.`);
    }
}

async function openFixture(browser: Browser, mode: ComponentMode): Promise<{ context: BrowserContext; page: Page }> {
    assertBuildInputs();

    const context = await browser.newContext({
        viewport: { width: COMPONENT_WIDTH, height: COMPONENT_HEIGHT },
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

async function waitForStablePixels(shoot: () => Promise<Buffer>, label: string, attempts = 5): Promise<void> {
    let previous = await shoot();

    for (let attempt = 1; attempt <= attempts; attempt++) {
        await new Promise((resolve) => setTimeout(resolve, 80));

        const current = await shoot();

        if (current.equals(previous)) {
            return;
        }

        previous = current;
    }

    console.warn(`[stability] "${ label }" was still changing after ${ attempts } attempts; capturing anyway.`);
}

test.describe("visual regression — Ui kit component primitives", () => {
    for (const surface of SURFACES) {
        for (const mode of MODES) {
            test(`${ surface.slug } @ ${ COMPONENT_WIDTH } ${ mode }`, async ({ browser }) => {
                const { context, page } = await openFixture(browser, mode);

                try {
                    const html = await page.evaluate(() => ({
                        lang: document.documentElement.lang,
                        dir: document.documentElement.dir,
                        dark: document.documentElement.classList.contains("dark"),
                        fonts: document.fonts.status,
                        loadedFaces: [...document.fonts].filter((face) => face.status === "loaded").length,
                    }));

                    expect(html.lang).toBe(COMPONENT_LOCALE);
                    expect(html.dir).toBe("rtl");
                    expect(html.dark).toBe(mode === "dark");
                    expect(html.fonts).toBe("loaded");
                    expect(html.loadedFaces).toBeGreaterThan(0);

                    const target = page.locator(`[data-vr-surface="${ surface.slug as ComponentSurface }"]`);

                    await expect(target).toBeVisible();

                    await waitForStablePixels(
                        () => target.screenshot({ animations: "disabled", caret: "hide" }),
                        `${ surface.slug } @ ${ COMPONENT_WIDTH } ${ mode }`
                    );

                    await expect(target).toHaveScreenshot(`${ COMPONENT_LOCALE }-${ surface.slug }-${ mode }.png`, {
                        animations: "disabled",
                        caret: "hide",
                    });
                } finally {
                    await context.close();
                }
            });
        }
    }
});
