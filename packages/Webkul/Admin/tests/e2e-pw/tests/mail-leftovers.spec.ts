import { execFileSync } from "child_process";
import path from "path";

import { expect, test } from "../fixtures/AdminFixtures";
import { fixturesDir, pinDatabase } from "../fixtures/env";

test.describe("mail list and thread labels", () => {
    test("names the inbox island by its folder, not Compose Mail", async ({ adminPage }) => {
        await adminPage.goto("admin/mail/inbox");

        await expect(adminPage.getByTestId("mail.list")).toHaveAttribute("aria-label", "Inbox");
    });

    test("thread items keep their timestamp when time_ago is absent", async ({ adminPage }) => {
        const subject = `Timestamp probe ${Date.now()}`;
        const { database, fromEnvFile } = pinDatabase();

        const output = execFileSync(
            "php",
            [
                path.join(fixturesDir, "seed-mail.php"),
                `--database=${database}`,
                ...(fromEnvFile ? ["--allow-env-database"] : []),
                subject,
            ],
            { encoding: "utf-8", input: "<p>Timestamp probe</p>" }
        );

        const seeded = JSON.parse(output.trim().split("\n").pop() ?? "");

        expect(seeded.database).toBe(database);

        await adminPage.route("**/admin/mail/inbox/*", async (route) => {
            const response = await route.fetch();
            const body = (await response.text())
                .replace(/"time_ago":"[^"]*"/g, '"time_ago":null')
                .replace(/&quot;time_ago&quot;:&quot;[^&]*&quot;/g, '&quot;time_ago&quot;:null');

            await route.fulfill({ response, body });
        });

        await adminPage.goto(`admin/mail/inbox/${seeded.id}`);

        const stamp = adminPage.getByTestId("mail.thread.time").first();

        await expect(stamp).toHaveAttribute("datetime", /^\d{4}-\d{2}-\d{2}T/);
        await expect(stamp).not.toHaveText("");
    });
});
