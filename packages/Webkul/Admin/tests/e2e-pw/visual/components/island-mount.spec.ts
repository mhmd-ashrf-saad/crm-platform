import { expect, test } from "@playwright/test";
import fs from "node:fs";
import path from "node:path";
import { fileURLToPath } from "node:url";
import type { Browser, BrowserContext, Page, Route } from "@playwright/test";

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

const UI_BUILD = path.join(projectRoot, "public/sijilna-ui/build");

const ORIGIN = "http://island.test";

const FIXTURE_URL = `${ ORIGIN }/fixture`;

const ISLAND = "theme-toggle";

const CHUNK_PREFIX = "ThemeToggle-";

function javascriptFile(pathname: string): { status: number; body: Buffer | string } {
    const file = path.join(UI_BUILD, pathname);

    if (! fs.existsSync(file)) {
        return { status: 404, body: "not found" };
    }

    return { status: 200, body: fs.readFileSync(file) };
}

function fixtureHtml(): string {
    return `<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
    <meta charset="utf-8">
    <title>Sijilna island mount contract fixture</title>
</head>
<body>
<button type="button" data-testid="requires-island" data-requires-island="${ ISLAND }">Compose</button>
<button type="button" data-testid="requires-other-island" data-requires-island="mail-inbox">Reply</button>
<div data-sijilna-island="${ ISLAND }"></div>
<script type="module" src="/ui.js"></script>
</body>
</html>`;
}

async function serveFixture(
    browser: Browser,
    onIslandChunk: (route: Route) => Promise<void>
): Promise<{ context: BrowserContext; page: Page }> {
    if (! fs.existsSync(path.join(UI_BUILD, "ui.js"))) {
        throw new Error(
            `Missing ${ path.relative(projectRoot, path.join(UI_BUILD, "ui.js")) }. Run the Ui build before this suite.`
        );
    }

    const context = await browser.newContext({
        viewport: { width: 1280, height: 900 },
        locale: "ar-SA",
        reducedMotion: "reduce",
    });

    const page = await context.newPage();

    await page.route("**/*", async (route) => {
        const url = new URL(route.request().url());

        if (url.origin !== ORIGIN) {
            return route.abort();
        }

        if (url.pathname === "/fixture") {
            return route.fulfill({ status: 200, contentType: "text/html; charset=utf-8", body: fixtureHtml() });
        }

        if (url.pathname === "/ui.js") {
            return route.fulfill({
                status: 200,
                contentType: "text/javascript; charset=utf-8",
                body: fs.readFileSync(path.join(UI_BUILD, "ui.js")),
            });
        }

        if (url.pathname.startsWith(`/chunks/${ CHUNK_PREFIX }`)) {
            return onIslandChunk(route);
        }

        if (url.pathname.startsWith("/chunks/")) {
            const file = javascriptFile(url.pathname);

            return route.fulfill({ status: file.status, contentType: "text/javascript; charset=utf-8", body: file.body });
        }

        return route.fulfill({ status: 404, contentType: "text/plain", body: "not found" });
    });

    return { context, page };
}

test.describe("island mount contract", () => {
    test("a control gated on an island starts disabled and is enabled once that island mounts", async ({ browser }) => {
        let releaseChunk: () => void = () => {};

        const chunkHeld = new Promise<void>((resolve) => {
            releaseChunk = resolve;
        });

        const { context, page } = await serveFixture(browser, async (route) => {
            await chunkHeld;

            const file = javascriptFile(new URL(route.request().url()).pathname);

            return route.fulfill({ status: file.status, contentType: "text/javascript; charset=utf-8", body: file.body });
        });

        try {
            await page.goto(FIXTURE_URL, { waitUntil: "load" });

            const control = page.getByTestId("requires-island");
            const host = page.locator(`[data-sijilna-island="${ ISLAND }"]`);

            await expect(control).toBeDisabled();
            await expect(host).not.toHaveAttribute("data-mounted", "true");

            releaseChunk();

            await expect(host).toHaveAttribute("data-mounted", "true");
            await expect(control).toBeEnabled();

            await expect(page.getByTestId("requires-other-island")).toBeDisabled();
        } finally {
            await context.close();
        }
    });

    test("a control stays disabled when its island fails to mount", async ({ browser }) => {
        const { context, page } = await serveFixture(browser, async (route) => {
            await route.fulfill({ status: 404, contentType: "text/plain", body: "not found" });
        });

        try {
            const mountFailure = page.waitForEvent("console", (message) => message.text().includes("failed to mount island"));

            await page.goto(FIXTURE_URL, { waitUntil: "load" });
            await mountFailure;

            const control = page.getByTestId("requires-island");
            const host = page.locator(`[data-sijilna-island="${ ISLAND }"]`);

            await expect(control).toBeDisabled();
            await expect(host).not.toHaveAttribute("data-mounted", "true");
        } finally {
            await context.close();
        }
    });
});
