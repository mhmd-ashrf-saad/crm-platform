import { expect, type Page } from "@playwright/test";

const hostSelector = (name: string) =>
    `[data-sijilna-island=${JSON.stringify(name)}][data-mounted="true"]`;

export async function waitForIsland(page: Page, name: string): Promise<void> {
    await expect(
        page.locator(hostSelector(name)).first(),
        `the ${ name } island must be mounted`
    ).toBeAttached();
}

export async function waitForAllIslands(page: Page): Promise<void> {
    // A page with no island host must fail rather than pass vacuously; callers assert a surface that renders islands.
    await expect.poll(() => page.evaluate(() => {
        const hosts = [...document.querySelectorAll("[data-sijilna-island]")];

        return hosts.length > 0 && hosts.every((host) => host.getAttribute("data-mounted") === "true");
    })).toBe(true);
}
