# Client onboarding — the go-live checklist and the handover pack

> **Status:** internal operator document. The checklist is ours; the pack it
> produces at step 12 is the shareable output.
> **Companions:** `deploy/README.md` (the provisioning and deploy procedure),
> [`incident-response.md`](incident-response.md) (backups and restore),
> [`support-sla.md`](support-sla.md) §9 (the per-client handover sheet),
> [`secrets-handling.md`](secrets-handling.md) (what may never be written down).

One list, worked top to bottom, so nothing is discovered missing during
handover. Every item ends in one of three states, written in the completed
checklist: **done** (with its evidence named), **simulated** (done against a
simulated client, values are placeholders), or **blocked** (the named
dependency or operator input that is missing). An item is not done because
someone believes it; it is done when its evidence can be pointed at.

## Rules that apply to the whole list

- **No secret enters the pack.** No password, `APP_KEY`, database credential
  or mail credential is written into the checklist or the handover pack, at
  any step. Credentials are handed over out of band and recorded as
  "handed over out of band, on <date>" — see
  [`secrets-handling.md`](secrets-handling.md).
- **Simulated is labelled simulated.** A run against a simulated client says
  so on its first line, and every placeholder value is marked as one. A
  simulated completion proves the checklist works; it is never evidence that
  a real client instance exists.
- **A promise is written before it is relied on.** Step 12 records what was
  promised to this client. Anything still sitting in a `DECISION` block in
  [`decisions-to-confirm.md`](decisions-to-confirm.md) is not promised until
  the operator closes it.

## The checklist

### 1. Domain and DNS

- [ ] Client hostname agreed and recorded (e.g. `crm.<client-domain>`).
- [ ] DNS for that hostname points at the instance host.
- [ ] Evidence: the DNS answer for the hostname, pasted into the completed
      checklist (a resolver reply, not a screenshot of a control panel).

### 2. TLS

- [ ] A certificate valid for the hostname is installed on the instance's
      web server, and `APP_FORCE_HTTPS=true` is set in the instance `.env`
      (`deploy/.env.deploy.example` ships it on).
- [ ] Evidence: `curl -s -o /dev/null -w '%{http_code}\n' https://<hostname>/admin/login`
      answers 200 over HTTPS, and the HTTP address redirects to HTTPS.

### 3. Hosting and provisioning

- [ ] The instance is provisioned unattended by
      `deploy/provision-instance.sh` (nginx + php-fpm + TLS per client
      instance), not by `php artisan serve`.
- [ ] Evidence: the provisioner's own completion output, and
      `make status` (HTTP codes, database counts, container state) green
      against the new instance.

### 4. Branding

- [ ] Product name, logo and colour palette supplied by the client and
      recorded in this checklist (the assets themselves are never committed
      to the repository).
- [ ] The resolved brand is applied by configuration, without code edits,
      to the admin UI and outgoing mail.
- [ ] Evidence: the resolved values written here, and a signed-in page and
      one outgoing mail carrying them. Where the per-client configuration
      mechanism is not yet on the branch being provisioned, this item is
      **blocked**, naming that mechanism bead — recorded inputs alone are
      not "applied".

### 5. Administrator account and password policy

- [ ] The administrator account is created or updated by
      `scripts/create-admin.php` from `SIJILNA_ADMIN_EMAIL` /
      `SIJILNA_ADMIN_PASSWORD` in the environment — never a default, never
      typed into a committed file.
- [ ] The password policy state and the rotation route are stated to the
      client; the password itself is handed over out of band.
- [ ] Evidence: an administrator sign-in against the new instance succeeds
      (HTTP status checked, not assumed), and the checklist records
      "handed over out of band" with the date — never the value.

### 6. Users and roles

- [ ] The client's users exist, each with the role agreed for them; no
      shared daily-use administrator account.
- [ ] Evidence: the user/role list (names and role names only — no
      credentials) recorded here, matching what the client asked for.

### 7. Mail configuration

- [ ] `MAIL_*` keys are set in the instance `.env` (the deploy template
      ships the relay host; credentials live only in that gitignored file).
- [ ] Evidence: one real outgoing mail (for example a password reset)
      delivered through the configured relay, recorded here by subject and
      date. The scheduled-task and queue halves are checked too: without
      `schedule:run` no inbound mail arrives and no campaign sends, and
      every screen stays healthy — see `docs/ops/README.md`.

### 8. Backup schedule

- [ ] The nightly backup and its retention are in place for this instance,
      and the pre-deploy dump behaviour is known to the operator.
- [ ] Evidence: the first successful backup artefact for this instance,
      named by date, and its verification result. A backup that has never
      been verified is recorded as unverified, not as a backup.

### 9. Data import

- [ ] The client's opening data is imported — or the client starts empty,
      and that choice is recorded.
- [ ] Evidence: the import's own counts (rows in, rows rejected) and a
      spot check of the imported records by a signed-in user. A dry run is
      recorded as a dry run.

### 10. Training session

- [ ] A training session for the client's users is held or scheduled, and
      who attended (or will attend) is recorded.
- [ ] Evidence: date, attendee names and the topics covered, written here.
      The client guide (`docs/client-guide/`) is the material handed over.

### 11. Support channel

- [ ] The support channel for this client is the one written in the
      per-client handover sheet (`support-sla.md` §9): mailbox, hours and
      severity routes, with every `DECISION` it depends on either closed or
      explicitly left unpromised.
- [ ] Evidence: the completed handover-sheet rows for this client.

### 12. Statement of what was promised, and the pack

- [ ] A short statement of what was promised to this client — scope,
      instances, channels, timescales — written in plain language and
      agreed, with anything undecided named as undecided rather than
      silently included.
- [ ] The handover pack is assembled from the completed items above:
      the completed checklist itself, the instance address and version
      probe result, the administrator handover note (out-of-band record),
      the user/role list, the mail and backup evidence lines, the training
      record, the support handover sheet, and this statement.
- [ ] Evidence: the pack's contents listed here, file by file. The pack
      contains no secret (see the rules above), which is checked before it
      leaves the operator's hands.

## Sign-off

- [ ] Every item above is done, simulated or blocked — none is blank.
- [ ] The client has received the pack and the out-of-band credential
      handover, and the date of each is recorded.

## Sources

- `deploy/provision-instance.sh`, `deploy/.env.deploy.example`,
  `deploy/README.md` — provisioning, TLS and the instance `.env` keys.
- `scripts/create-admin.php`, `scripts/README.md` — the administrator account.
- [`incident-response.md`](incident-response.md) — backups, retention, restore.
- [`support-sla.md`](support-sla.md) §9 — the per-client handover sheet.
- [`secrets-handling.md`](secrets-handling.md) — what never enters a document.
- `docs/client-guide/` — the training and handover material for users.
