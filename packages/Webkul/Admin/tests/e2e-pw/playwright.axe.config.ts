import { defineConfig } from "@playwright/test";
import path from "path";
import { fileURLToPath } from "url";

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);

export default defineConfig({
    testDir: path.resolve(__dirname, "visual/components"),

    testMatch: ["axe.spec.ts", "dialog-keyboard.spec.ts", "island-mount.spec.ts"],

    timeout: 60 * 1000,

    outputDir: path.resolve(__dirname, "../../test-results/axe"),

    fullyParallel: false,
    workers: 1,
    retries: 0,
    forbidOnly: !!process.env.CI,

    reporter: [["list"]],

    use: {
        browserName: "chromium",
        viewport: { width: 1280, height: 900 },
        deviceScaleFactor: 1,
        locale: "ar-SA",
        timezoneId: "Asia/Riyadh",
        reducedMotion: "reduce",
        screenshot: "off",
        video: "off",
        trace: "off",
    },

    projects: [
        {
            name: "axe-chromium",
            use: { browserName: "chromium" },
        },
    ],
});
