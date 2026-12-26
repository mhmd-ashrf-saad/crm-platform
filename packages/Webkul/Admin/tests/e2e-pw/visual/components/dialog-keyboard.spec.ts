import { expect, test } from "@playwright/test";
import { createRequire } from "node:module";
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

const UI_ROOT = path.join(projectRoot, "packages/Sijilna/Ui");

const UI_SRC = path.join(UI_ROOT, "resources/js");

const VUE_BROWSER_PATH = path.join(UI_ROOT, "node_modules/vue/dist/vue.esm-browser.prod.js");

const ORIGIN = "http://dialog.test";

type CompilerSfc = {
    parse: (source: string, options: { filename: string }) => { descriptor: unknown };
    compileScript: (descriptor: unknown, options: { id: string; inlineTemplate: boolean }) => { content: string };
};

function compiler(): CompilerSfc {
    const loader = createRequire(path.join(UI_ROOT, "package.json"));

    return loader("@vue/compiler-sfc") as CompilerSfc;
}

function rewriteImports(code: string): string {
    return code
        .replace(/from\s+['"]vue['"]/g, "from './vue.js'")
        .replace(/from\s+['"](?:\.\.?\/)+(?:lib\/)?([\w-]+)(?:\.vue|\.js)?['"]/g, "from './$1.js'");
}

function compileSfc(file: string, id: string): string {
    const sfc = compiler();
    const source = fs.readFileSync(file, "utf8");
    const { descriptor } = sfc.parse(source, { filename: file });

    return rewriteImports(sfc.compileScript(descriptor, { id, inlineTemplate: true }).content);
}

function componentStub(name: string): string {
    return `export default { name: '${ name }', render() { return null; } };`;
}

function moduleSources(): Record<string, string> {
    const files: Record<string, string> = {
        "/vue.js": fs.readFileSync(VUE_BROWSER_PATH, "utf8"),
        "/unique-id.js": rewriteImports(fs.readFileSync(path.join(UI_SRC, "lib/unique-id.js"), "utf8")),
        "/useFocusTrap.js": rewriteImports(fs.readFileSync(path.join(UI_SRC, "lib/useFocusTrap.js"), "utf8")),
        "/UiIcon.js": componentStub("UiIcon"),
        "/UiGlyph.js": componentStub("UiGlyph"),
        "/UiModal.js": compileSfc(path.join(UI_SRC, "components/UiModal.vue"), "dialog-keyboard-modal"),
        "/UiConfirmModal.js": compileSfc(path.join(UI_SRC, "components/UiConfirmModal.vue"), "dialog-keyboard-confirm"),
        "/UiSidePanel.js": compileSfc(path.join(UI_SRC, "components/UiSidePanel.vue"), "dialog-keyboard-side-panel"),
    };

    files["/harness"] = harnessHtml();

    return files;
}

function harnessHtml(): string {
    return `<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
    <meta charset="utf-8">
    <title>Sijilna Ui kit — dialog keyboard harness</title>
    <style>body { margin: 0; font-family: sans-serif; }</style>
</head>
<body>
<div id="app"></div>
<script type="module">
import { createApp, h, ref } from './vue.js';
import UiModal from './UiModal.js';
import UiConfirmModal from './UiConfirmModal.js';
import UiSidePanel from './UiSidePanel.js';

const Harness = {
    setup() {
        const first = ref(false);
        const second = ref(false);
        const scroll = ref(false);
        const confirmOne = ref(false);
        const confirmTwo = ref(false);
        const side = ref(false);

        const button = (id, label, onOpen) => h('button', { id, type: 'button', onClick: onOpen }, label);

        return () => h('div', { id: 'harness' }, [
            button('open-first', 'Open first dialog', () => { first.value = true; }),
            button('open-second', 'Open second dialog', () => { second.value = true; }),
            button('open-scroll', 'Open scroll dialog', () => { scroll.value = true; }),
            button('open-confirm', 'Open confirm', () => { confirmOne.value = true; }),
            button('open-confirm-two', 'Open second confirm', () => { confirmTwo.value = true; }),
            button('open-side', 'Open side panel', () => { side.value = true; }),
            h(UiModal, {
                modelValue: first.value,
                'onUpdate:modelValue': (value) => { first.value = value; },
                title: 'First dialog',
                testid: 'harness.first',
            }, {
                default: () => [
                    h('input', { id: 'first-field', type: 'text', 'aria-label': 'First field' }),
                    h('button', { id: 'first-apply', type: 'button' }, 'Apply first'),
                ],
            }),
            h(UiModal, {
                modelValue: second.value,
                'onUpdate:modelValue': (value) => { second.value = value; },
                title: 'Second dialog',
                testid: 'harness.second',
            }, {
                default: () => h('p', 'Second body'),
            }),
            h(UiModal, {
                modelValue: scroll.value,
                'onUpdate:modelValue': (value) => { scroll.value = value; },
                title: 'Scroll dialog',
                testid: 'harness.scroll',
            }, {
                default: () => [
                    h('div', { id: 'scroll-region', style: 'max-height: 40px; overflow-y: auto;' }, [
                        h('div', { style: 'height: 200px;' }, 'Scrollable body'),
                    ]),
                    h('button', { id: 'scroll-apply', type: 'button' }, 'Apply scroll'),
                    h('div', { id: 'scroll-tail', style: 'max-height: 40px; overflow-y: auto;' }, [
                        h('div', { style: 'height: 200px;' }, 'Scrollable footer'),
                    ]),
                ],
            }),
            h(UiConfirmModal, {
                modelValue: confirmOne.value,
                'onUpdate:modelValue': (value) => { confirmOne.value = value; },
                title: 'Delete first record?',
                message: 'First record is moved to the trash.',
                confirmLabel: 'Delete',
                cancelLabel: 'Cancel',
            }),
            h(UiConfirmModal, {
                modelValue: confirmTwo.value,
                'onUpdate:modelValue': (value) => { confirmTwo.value = value; },
                title: 'Delete second record?',
                message: 'Second record is moved to the trash.',
                confirmLabel: 'Delete',
                cancelLabel: 'Cancel',
            }),
            h(UiSidePanel, {
                open: side.value,
                'onUpdate:open': (value) => { side.value = value; },
                title: 'Filters',
            }, {
                default: () => h('input', { id: 'side-field', type: 'text', 'aria-label': 'Side field' }),
            }),
        ]);
    },
};

createApp(Harness).mount('#app');
window.__harnessReady = true;
</script>
</body>
</html>`;
}

async function openHarness(browser: Browser): Promise<{ context: BrowserContext; page: Page }> {
    if (! fs.existsSync(VUE_BROWSER_PATH)) {
        throw new Error(
            `Missing ${ path.relative(projectRoot, VUE_BROWSER_PATH) }. Install the Ui package dependencies before the dialog keyboard run.`
        );
    }

    const context = await browser.newContext({
        viewport: { width: 1280, height: 900 },
        deviceScaleFactor: 1,
        locale: "ar-SA",
        reducedMotion: "reduce",
    });

    const page = await context.newPage();
    const sources = moduleSources();

    await page.route("**/*", async (route) => {
        const url = new URL(route.request().url());

        if (url.origin !== ORIGIN) {
            return route.abort();
        }

        const body = sources[url.pathname];

        if (body === undefined) {
            return route.fulfill({ status: 404, contentType: "text/plain", body: "not found" });
        }

        const contentType = url.pathname.endsWith(".js") ? "text/javascript; charset=utf-8" : "text/html; charset=utf-8";

        await route.fulfill({ status: 200, contentType, body });
    });

    await page.goto(`${ ORIGIN }/harness`, { waitUntil: "load" });
    await page.waitForFunction(() => (window as unknown as { __harnessReady?: boolean }).__harnessReady === true);

    return { context, page };
}

async function focusInsideDialog(page: Page): Promise<boolean> {
    return page.evaluate(() => {
        const active = document.activeElement;

        return [...document.querySelectorAll('[role="dialog"], [role="alertdialog"]')].some((dialog) => {
            return dialog.contains(active) && dialog.getBoundingClientRect().height > 0;
        });
    });
}

test.describe("accessibility — Ui kit dialog keyboard behaviour", () => {
    test("UiModal opens as a modal dialog with its heading as name, traps Tab and returns focus on Escape", async ({
        browser,
    }) => {
        const { context, page } = await openHarness(browser);

        try {
            await page.locator("#open-first").focus();
            await page.keyboard.press("Enter");

            const dialog = page.getByRole("dialog", { name: "First dialog" });

            await expect(dialog).toBeVisible();
            await expect(dialog).toHaveAttribute("aria-modal", "true");

            const labelledBy = await dialog.getAttribute("aria-labelledby");

            expect(labelledBy).toBeTruthy();
            await expect(page.locator(`[id="${ labelledBy }"]`)).toHaveText("First dialog");

            await expect.poll(() => focusInsideDialog(page)).toBe(true);

            for (let index = 0; index < 6; index++) {
                await page.keyboard.press(index % 2 === 0 ? "Tab" : "Shift+Tab");

                expect(await focusInsideDialog(page), `Tab stop ${ index }`).toBe(true);
            }

            await page.keyboard.press("Escape");

            await expect(page.getByRole("dialog")).toHaveCount(0);
            await expect(page.locator("#open-first")).toBeFocused();
        } finally {
            await context.close();
        }
    });

    test("UiModal tabs through scrollable regions and still wraps at the dialog edge", async ({
        browser,
    }) => {
        const { context, page } = await openHarness(browser);

        try {
            await page.locator("#open-scroll").focus();
            await page.keyboard.press("Enter");

            await expect(page.getByRole("dialog", { name: "Scroll dialog" })).toBeVisible();
            await expect.poll(() => focusInsideDialog(page)).toBe(true);

            let reached = false;

            for (let index = 0; index < 8; index++) {
                await page.keyboard.press("Tab");

                if (await page.locator("#scroll-apply").evaluate((el) => el === document.activeElement)) {
                    reached = true;
                    break;
                }

                expect(await focusInsideDialog(page), `Tab stop ${ index } stays inside the dialog`).toBe(true);
            }

            expect(reached, "Tab reaches the control after the scrollable region").toBe(true);

            await page.keyboard.press("Tab");

            expect(
                await page.locator("#scroll-tail").evaluate((el) => el === document.activeElement),
                "Tab reaches the scrollable region after the control"
            ).toBe(true);

            for (let index = 0; index < 6; index++) {
                await page.keyboard.press("Tab");

                expect(await focusInsideDialog(page), `Tab stop after the trailing region ${ index } stays inside the dialog`).toBe(true);
            }
        } finally {
            await context.close();
        }
    });

    test("UiConfirmModal exposes an alertdialog described by its message and returns focus on Escape", async ({
        browser,
    }) => {
        const { context, page } = await openHarness(browser);

        try {
            await page.locator("#open-confirm").focus();
            await page.keyboard.press("Enter");

            const dialog = page.getByRole("alertdialog", { name: "Delete first record?" });

            await expect(dialog).toBeVisible();
            await expect(dialog).toHaveAttribute("aria-modal", "true");

            const describedBy = await dialog.getAttribute("aria-describedby");

            expect(describedBy).toBeTruthy();
            await expect(page.locator(`[id="${ describedBy }"]`)).toHaveText("First record is moved to the trash.");

            await expect.poll(() => focusInsideDialog(page)).toBe(true);

            await page.keyboard.press("Tab");

            expect(await focusInsideDialog(page)).toBe(true);

            await page.keyboard.press("Escape");

            await expect(page.getByRole("alertdialog")).toHaveCount(0);
            await expect(page.locator("#open-confirm")).toBeFocused();
        } finally {
            await context.close();
        }
    });

    test("UiSidePanel drawer opens as a modal dialog, traps Tab and returns focus on Escape", async ({ browser }) => {
        const { context, page } = await openHarness(browser);

        try {
            await page.locator("#open-side").focus();
            await page.keyboard.press("Enter");

            const dialog = page.getByRole("dialog", { name: "Filters" });

            await expect(dialog).toBeVisible();
            await expect(dialog).toHaveAttribute("aria-modal", "true");
            await expect.poll(() => focusInsideDialog(page)).toBe(true);

            for (let index = 0; index < 4; index++) {
                await page.keyboard.press("Tab");

                expect(await focusInsideDialog(page), `Tab stop ${ index }`).toBe(true);
            }

            await page.keyboard.press("Escape");

            await expect(page.getByRole("dialog")).toHaveCount(0);
            await expect(page.locator("#open-side")).toBeFocused();
        } finally {
            await context.close();
        }
    });

    test("stacked dialogs hand Escape to the topmost trap only", async ({ browser }) => {
        const { context, page } = await openHarness(browser);

        try {
            await page.locator("#open-first").focus();
            await page.keyboard.press("Enter");

            await expect(page.getByRole("dialog", { name: "First dialog" })).toBeVisible();

            await page.evaluate(() => {
                (document.getElementById("open-second") as HTMLElement).focus();
            });
            await page.keyboard.press("Enter");

            await expect(page.getByRole("dialog")).toHaveCount(2);

            await page.keyboard.press("Escape");

            await expect(page.getByRole("dialog")).toHaveCount(1);
            await expect(page.getByRole("dialog", { name: "First dialog" })).toBeVisible();
            await expect(page.locator("#open-second")).toBeFocused();

            await page.keyboard.press("Escape");

            await expect(page.getByRole("dialog")).toHaveCount(0);
            await expect(page.locator("#open-first")).toBeFocused();
        } finally {
            await context.close();
        }
    });

    test("each dialog instance renders its own title and message id", async ({ browser }) => {
        const { context, page } = await openHarness(browser);

        try {
            await page.evaluate(() => {
                (document.getElementById("open-first") as HTMLElement).click();
                (document.getElementById("open-second") as HTMLElement).click();
            });

            await expect(page.getByRole("dialog")).toHaveCount(2);

            const titles = await page.evaluate(() => {
                return [...document.querySelectorAll('[role="dialog"]')].map((dialog) => {
                    const id = dialog.getAttribute("aria-labelledby");

                    return { id, text: id ? document.getElementById(id)?.textContent?.trim() ?? null : null };
                });
            });

            expect(new Set(titles.map((title) => title.id)).size).toBe(2);
            expect(titles.map((title) => title.text).sort()).toEqual(["First dialog", "Second dialog"]);

            await page.evaluate(() => {
                (document.getElementById("open-confirm") as HTMLElement).click();
                (document.getElementById("open-confirm-two") as HTMLElement).click();
            });

            await expect(page.getByRole("alertdialog")).toHaveCount(2);

            const messages = await page.evaluate(() => {
                return [...document.querySelectorAll('[role="alertdialog"]')].map((dialog) => {
                    const id = dialog.getAttribute("aria-describedby");

                    return { id, text: id ? document.getElementById(id)?.textContent?.trim() ?? null : null };
                });
            });

            expect(new Set(messages.map((message) => message.id)).size).toBe(2);
            expect(messages.map((message) => message.text).sort()).toEqual([
                "First record is moved to the trash.",
                "Second record is moved to the trash.",
            ]);
        } finally {
            await context.close();
        }
    });
});
