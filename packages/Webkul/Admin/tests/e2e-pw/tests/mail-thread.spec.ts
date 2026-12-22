import { execFileSync } from "child_process";
import path from "path";

import { expect, test } from "../fixtures/AdminFixtures";
import { fixturesDir, pinDatabase } from "../fixtures/env";

import { MailPage, mailData } from "../pages/MailPage";
import { runSuffix } from "../utils/acl";

/**
 * A mail body is attacker-supplied — it arrives from whoever sent the mail, not from the CRM — and
 * the thread view prints it into an authenticated admin page through the `v-safe-html` directive,
 * which is DOMPurify. That directive is the only thing between a crafted body and the admin's
 * session, so it is what this suite pins.
 *
 * Two facts about the environment shape how the suite is written:
 *
 * 1. Mail is composed as a draft rather than sent. Delivery needs a reachable SMTP host, which a
 *    test installation does not have, and a failed send leaves the record in `draft`.
 * 2. The draft route answers with JSON (`EmailController::view` returns a resource for the draft
 *    folder), so there is no rendered body to inspect there. The mail is moved to the inbox first,
 *    which is the folder whose view renders HTML — the same record, through the real view.
 */
test.describe.serial("mail thread and reply", () => {
    const suffix = runSuffix();

    const threadSubject = `Thread ${suffix}`;

    /**
     * Compose a mail carrying `body`, then move it into the inbox so the rendering path under test
     * is the HTML view rather than the draft folder's JSON.
     */
    async function seedInboxMail(adminPage: any, subject: string, body: string) {
        const mailPage = new MailPage(adminPage);

        await mailPage.navigateToMailInboxPage();

        await mailPage.saveDraftEmail({ ...mailData, subject, body }, "normal");

        /**
         * The draft's own id, read from the grid the mailbox itself uses. The rows are click
         * handlers rather than links, so there is no href to parse — the datagrid JSON is where the
         * id actually lives.
         */
        const grid = await adminPage.request.get(
            `admin/mail/draft?pagination[page]=1&pagination[per_page]=200`,
            { headers: { "X-Requested-With": "XMLHttpRequest", Accept: "application/json" } }
        );

        const record = ((await grid.json()).records ?? []).find((row: any) =>
            String(row.subject ?? "").includes(subject)
        );

        expect(record, "the seeded draft should be findable by its subject").toBeTruthy();

        await moveMailToInbox(adminPage, record.id);
    }

    async function moveMailToInbox(adminPage: any, mailId: number) {
        /**
         * `mass-update` moves the record into the inbox, which is the folder whose view renders
         * HTML — the draft route answers with JSON and would expose no rendered body to inspect.
         *
         * The request is issued from the page rather than through the api context, so the browser
         * attaches the session's current csrf cookie itself. Reading that cookie and replaying it
         * as a header worked only while it was fresh: the saved sign-in state carries one from an
         * earlier session, and a stale token is refused.
         */
        const status = await adminPage.evaluate(async (mailId: number) => {
            const body = new FormData();

            body.append("indices[0]", String(mailId));
            body.append("folders[0]", "inbox");
            body.append("value", "inbox");

            /**
             * Read from `document.cookie` so the token is the one this session currently holds,
             * whatever the saved sign-in state was carrying.
             */
            const token = decodeURIComponent(
                document.cookie.split("; ").find((entry) => entry.startsWith("XSRF-TOKEN="))?.split("=")[1] ?? ""
            );

            const response = await fetch("/admin/mail/mass-update", {
                method: "POST",
                headers: {
                    "X-Requested-With": "XMLHttpRequest",
                    "X-XSRF-TOKEN": token,
                },
                credentials: "same-origin",
                body,
            });

            return response.status;
        }, mailId);

        expect(status, "the mail should move into the inbox").toBeLessThan(400);
    }

    /**
     * Seed a mail whose body is real markup, the way an incoming mail arrives: stored verbatim
     * by the server and never passed through the composer's editor.
     *
     * The composer path cannot seed these probes honestly. `fill()` on its contenteditable
     * inserts text, so the payload was stored HTML-escaped and no handler ever reached the DOM;
     * the editor's own content setter is no better, because TinyMCE's schema strips event
     * handlers before the body is saved, so the sanitizer under test would again have nothing to
     * strip. Posting the draft directly stores the payload as-is — the same state an
     * attacker-sent mail is in when the thread view renders it — and the returned record is
     * asserted to carry the payload verbatim, so a seeding change that starts escaping or
     * stripping again fails here instead of passing vacuously downstream.
     */
    async function seedRawInboxMail(adminPage: any, subject: string, body: string) {
        const mailPage = new MailPage(adminPage);

        await mailPage.navigateToMailInboxPage();

        const created = await adminPage.evaluate(
            async ({ subject, body, replyTo }: { subject: string; body: string; replyTo: string }) => {
                const form = new FormData();

                form.append("reply_to[0]", replyTo);
                form.append("subject", subject);
                form.append("reply", body);
                form.append("is_draft", "1");

                const token = decodeURIComponent(
                    document.cookie.split("; ").find((entry) => entry.startsWith("XSRF-TOKEN="))?.split("=")[1] ?? ""
                );

                const response = await fetch("/admin/mail/create", {
                    method: "POST",
                    headers: {
                        "X-Requested-With": "XMLHttpRequest",
                        "X-XSRF-TOKEN": token,
                    },
                    credentials: "same-origin",
                    body: form,
                });

                return { status: response.status, payload: await response.json().catch(() => null) };
            },
            { subject, body, replyTo: mailData.replyTo }
        );

        expect(created.status, "the raw draft should be accepted").toBeLessThan(400);

        const storedBody: string = created.payload?.data?.reply ?? "";

        expect(
            storedBody,
            "the stored body must carry the payload as markup, or the assertions below test nothing"
        ).toContain(body);

        await moveMailToInbox(adminPage, created.payload.data.id);
    }

    /**
     * The rendered mail body container, scoped by the payload element it must hold.
     *
     * Vue consumes the `v-safe-html` directive attribute when it mounts the in-DOM template, so
     * `div[v-safe-html]` matches nothing in the live page even though the sanitized markup is
     * rendered inside the element. The rebuilt thread (slice 7) renders that markup in its
     * `t-mail-thread__body` element — the class the mail view's own header and sender blocks do
     * not carry, so `.first()` can no longer land on a header div with no payload in it. The `has`
     * marker — the safe element each case's payload must survive as — keeps only the container
     * that actually rendered the body.
     */
    function mailBody(adminPage: any, marker: any) {
        return adminPage.getByTestId("mail.thread.body").filter({ has: marker });
    }

    /**
     * Seed a mail straight into the database, bypassing compose, TinyMCE and the HTTP layer alike.
     *
     * `seedRawInboxMail` already skips the editor, but its POST still passes through the
     * controller and `EmailRepository::create()`, so a clean render could in principle be
     * credited to either of those instead of to DOMPurify. Writing the record directly (through
     * `fixtures/seed-mail.php`, which refuses to seed any database the run may not name) leaves
     * exactly one layer between the stored payload and the page: the `v-safe-html` sanitizer.
     * The helper reads the row back and refuses to report success unless the stored body is the
     * payload verbatim, and the returned database is asserted to be the one the run pinned.
     */
    async function seedDbInboxMail(subject: string, body: string) {
        const { database, fromEnvFile } = pinDatabase();

        const script = path.join(fixturesDir, "seed-mail.php");

        const output = execFileSync(
            "php",
            [script, `--database=${database}`, ...(fromEnvFile ? ["--allow-env-database"] : []), subject],
            { encoding: "utf-8", input: body }
        );

        const lastLine = output.trim().split("\n").pop() ?? "";

        const seeded = JSON.parse(lastLine);

        expect(
            seeded.database,
            "the mail must be seeded into the database this run pinned"
        ).toBe(database);

        expect(
            seeded.storedReply,
            "the DB-seeded body must be stored verbatim, or the assertions below test nothing"
        ).toBe(body);
    }

    async function openInboxMail(adminPage: any, subject: string) {
        const mailPage = new MailPage(adminPage);

        await mailPage.navigateToMailInboxPage();
        await mailPage.searchEmail(subject);

        const row = adminPage.locator(`[data-testid="mail.row"][data-subject=${JSON.stringify(subject)}]`).first();

        await expect(row).toBeVisible();

        await row.getByTestId("mail.row.subject").click();
    }

    test("a composed mail is stored and listed by its subject", async ({ adminPage }) => {
        const mailPage = new MailPage(adminPage);

        await mailPage.navigateToMailInboxPage();

        await mailPage.saveDraftEmail({ ...mailData, subject: threadSubject }, "normal");

        await mailPage.navigateToMailDraftPage();
        await mailPage.searchEmail(threadSubject);

        await expect(
            adminPage.getByTestId("mail.row.subject").first()
        ).toContainText(threadSubject);
    });

    /**
     * The security half. A body carrying a script must reach the page as inert content, never as
     * something the browser runs.
     */
    test("@security a script in a mail body is not executed when the mail is opened", async ({
        adminPage,
    }) => {
        const payloadSubject = `XSS probe ${suffix}`;

        await seedRawInboxMail(
            adminPage,
            payloadSubject,
            `<img src=x onerror="window.__xss_executed = true">`
        );

        await openInboxMail(adminPage, payloadSubject);

        const executed = await adminPage.evaluate(() => (window as any).__xss_executed === true);

        expect(executed, "a mail body must never execute script in the admin's session").toBe(false);

        /**
         * Non-vacuity, rendered side: the sanitizer keeps the safe element but drops the handler.
         * An absent `img` would mean the payload never arrived as markup (escaped text renders as
         * visible text instead — also asserted), and a present handler would mean it executed
         * above. Only an `img` with no `onerror` proves DOMPurify ran on live markup.
         */
        const body = mailBody(adminPage, adminPage.locator('img[src="x"]'));

        const images = body.locator("img");

        await expect(images.first()).toBeAttached();

        expect(
            await images.first().getAttribute("onerror"),
            "the image handler must be stripped by the sanitizer"
        ).toBeNull();

        expect(
            await body.innerText(),
            "the payload must not be shown as escaped text"
        ).not.toContain("<img");
    });

    test("@security an inline event handler is stripped from the rendered body", async ({
        adminPage,
    }) => {
        const payloadSubject = `Handler probe ${suffix}`;

        await seedRawInboxMail(
            adminPage,
            payloadSubject,
            `<a href="#" onclick="window.__xss_clicked = true">click</a>`
        );

        await openInboxMail(adminPage, payloadSubject);

        /**
         * The assertion is scoped to the rendered body rather than the whole page: the admin layout
         * has handlers of its own, and counting those would make this pass or fail for reasons that
         * have nothing to do with the mail's content.
         *
         * DOMPurify keeps safe markup but drops the handler, so the anchor survives and its
         * `onclick` does not.
         */
        const body = mailBody(adminPage, adminPage.getByRole("link", { name: "click" }));

        const handlersInBody = await body
            .locator("[onclick], [onerror], [onload]")
            .count();

        expect(
            handlersInBody,
            "no inline event handler may survive into the rendered mail body"
        ).toBe(0);

        /**
         * Non-vacuity, rendered side: the anchor itself survives sanitizing, without its handler.
         * Escaped text would leave no anchor at all, so a zero handler count alone would again
         * prove nothing.
         */
        const anchor = body.getByRole("link", { name: "click" }).first();

        await expect(anchor).toBeAttached();

        expect(
            await anchor.getAttribute("onclick"),
            "the anchor handler must be stripped by the sanitizer"
        ).toBeNull();
    });

    /**
     * The attribution case: handlers are stored in the `emails` row itself, untouched by the
     * editor, the HTTP layer and the repository, so when the rendered body carries the safe
     * elements and none of the handlers, `v-safe-html` (DOMPurify) did the stripping — nothing
     * else was in a position to.
     */
    test("@security a DB-seeded handler payload is stripped by the sanitizer alone", async ({
        adminPage,
    }) => {
        const payloadSubject = `DB-seeded handler probe ${suffix}`;

        await seedDbInboxMail(
            payloadSubject,
            `<p onclick="window.__xss_db_clicked = true">safe text</p>` +
                `<img src=x onerror="window.__xss_db_executed = true">` +
                `<a href="#" onload="window.__xss_db_loaded = true">safe link</a>`
        );

        await openInboxMail(adminPage, payloadSubject);

        const executed = await adminPage.evaluate(() =>
            (window as any).__xss_db_executed === true ||
            (window as any).__xss_db_loaded === true
        );

        expect(executed, "a DB-seeded mail body must never execute script in the admin's session").toBe(false);

        const body = mailBody(adminPage, adminPage.locator('img[src="x"]'));

        await expect(body).toHaveCount(1);

        /**
         * Safe markup survives: a missing element would mean the payload never arrived as markup,
         * and a zero handler count over an empty body would again prove nothing.
         */
        await expect(body.locator("p").first()).toContainText("safe text");
        await expect(body.getByRole("link", { name: "safe link" }).first()).toBeAttached();
        await expect(body.locator("img").first()).toBeAttached();

        const handlersInBody = await body
            .locator("[onclick], [onerror], [onload]")
            .count();

        expect(
            handlersInBody,
            "every handler stored in the row must be stripped by the sanitizer alone"
        ).toBe(0);
    });

    /**
     * The thread view must render for a mail the admin may read. This one is seeded into the inbox
     * like the security cases above, because the draft folder answers with JSON rather than a
     * rendered page.
     */
    test("the mail view renders a thread the admin is allowed to read", async ({ adminPage }) => {
        const viewSubject = `Thread view ${suffix}`;

        await seedInboxMail(adminPage, viewSubject, "A plain body with no markup.");

        await openInboxMail(adminPage, viewSubject);

        await expect(adminPage.getByRole("paragraph").first()).toBeVisible();
    });
});
