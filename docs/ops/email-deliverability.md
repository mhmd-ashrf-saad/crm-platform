# Email deliverability — per-instance runbook

Status: **internal operator runbook**. This is the canonical, ordered checklist
for making a new Sijilna instance's outbound mail land in the inbox instead of
spam. It does not replace the DNS or provider consoles: every step that
publishes a record or sends a seed message is executed per instance by the
operator (bead `crm-l5b.3`), and the evidence is filed in the record table at
the end of this document.

Companions, in the order you will need them:

- [`secrets-handling.md`](secrets-handling.md) §1b and §3e — custody of the
  SMTP credentials and of the app-side DKIM key (§3e is where the provider
  decision, D30, is recorded).
- [`decisions-to-confirm.md`](decisions-to-confirm.md) D30 — which
  provider, which sending domain, and who owns the account. **D30 stays open**:
  this runbook states a default to execute against, not a decision.
- [`../../deploy/README.md`](../../deploy/README.md), "Deliverability records
  at Cloudflare" — the measured vendor-instance record (2026-10-23), the
  failure-code table (`525`/`535`/`550`), and the `dig` checks as first run
  there. This runbook generalises that section to any instance; where the two
  disagree on a general rule, this file governs the procedure and
  `deploy/README.md` governs the vendor instance's measured state.

**No secret values in this document or in any tracked file.** Provider keys,
SMTP passwords and DKIM private keys are never pasted here, never committed,
and never recorded in the record table. Key names only.

> **DECISION (D30, open)** — which SMTP provider and which sending domain each
> client instance uses, and who owns the account. The recorded default for
> executing this runbook is a **client-owned Brevo account** (the vendor
> instance's provider); deviate to Google Workspace or Microsoft 365 only when
> the client already has that account, and verify SMTP-auth availability at
> execution time, because both providers have been restricting it. Do not
> present the default as decided.

## The order matters

Work the steps in this order. Later steps cannot compensate for an earlier one
skipped: a perfect SPF/DKIM/DMARC set still fails at `AUTH` with `525` if the
provider key is not allowed from the instance's egress IP, and a green provider
check still proves nothing about inbox placement.

### 1. Inventory every sender on the domain — before adding anyone

Write down, for the exact domain that will appear in `MAIL_FROM_ADDRESS`:

- who else sends as this domain today (a mailbox provider's own sending
  (`send-as` in Gmail/Workspace), Cloudflare Email Routing outbound, a
  form-to-email plugin, a printer/scanner, `mail()` on another host);
- the domain's current MX hosts and its current SPF value, read with
  [`dig`](#8-verify-each-record-with-dig-then-prove-placement-with-seeds) below, before any edit;
- the sending subdomain if one is chosen (§7), and confirmation that nobody
  else sends from it;
- the instance's **public egress IP** as the provider will see it (the host's
  NAT address, not a container address), plus what would change it (a second
  egress path, a failover, a rebuilt host).

This inventory is what step 3 appends to. Replacing a record without it
de-authorises senders you did not know about, and the symptom appears in
somebody else's inbox days later.

### 2. Provider account, and the IP allow-list BEFORE the first send

Create (or reuse, per D30) the provider account, create the SMTP key, and —
before any message is sent — allow the instance's public egress IP to use that
key.

This ordering is the lesson of the vendor instance's first real send: Brevo
keys can be restricted to authorised IPs, and a connection from anywhere else
is refused at `AUTH` time with **`525 5.7.1 Unauthorized IP address`** before
the domain, the sender or the content is ever considered
(`deploy/README.md`, "Configure a provider", failure 1). The fix is at the
provider's SMTP screen (Brevo → SMTP & API → SMTP → Authorized IPs): add the
egress IP recorded in step 1. Nothing about the domain matters until this
passes.

Record, per instance: where the allow-list is managed, the egress IP(s) on it,
and the date verified. Re-check it on every key rotation
([`secrets-handling.md`](secrets-handling.md) §3e step 5), on every egress-IP
change, and whenever a send answers `525`.

### 3. SPF — exactly one record, append, never replace

A domain must have **exactly one** SPF TXT record; a second one is a permanent
`permerror` and every sender on the domain then fails. So publishing SPF is an
**edit of the existing value**: append the provider's include to whatever the
step-1 inventory found, keeping every existing mechanism and the closing
qualifier. Example shape (copy the include the provider prints at execution;
do not assume this one):

```text
v=spf1 include:_spf.mx.cloudflare.net include:spf.brevo.com ~all
```

On a domain with no SPF record yet, the new record is that single TXT. Keep
the total DNS-lookup count in view (SPF allows at most 10) — **verify at
execution** if other includes are already present. Note in the record table
who else was sending before the change, so a later failure can be attributed.

### 4. DKIM — one signing path only: provider delegation or app-side, never both

Choose exactly one way the message gets signed. Signing twice (app-side plus
provider) corrupts the signature; signing neither fails DMARC alignment.

**a. Provider signing by delegation (the vendor instance's path).** The
provider publishes named selectors at the sending domain as CNAMEs to
provider-held keys (Brevo: `brevo1._domainkey` and `brevo2._domainkey`, whose
targets serve live 2048-bit keys), and signs with `d=<sending domain>`. The
public half lives only in DNS; there is no key on this host to custody. Keep
delegated CNAMEs **DNS-only** where the DNS host offers a proxy switch (on
Cloudflare, a proxied CNAME is answered by the edge, not by the provider) —
as measured on the vendor instance, `deploy/README.md`, "Deliverability
records at Cloudflare", item 2.

**b. App-side signing (opt-in, only when the provider does not sign).** The
application signs with Symfony's `DkimSigner` through `DkimSigningTransport`,
active only when **all three** of `MAIL_DKIM_SELECTOR`, `MAIL_DKIM_DOMAIN` and
`MAIL_DKIM_KEY` are set; unset is a byte-identical pass-through, and a partial
set logs CRITICAL and signs nothing (`config/mail.php`, Slice 1,
`crm-l5b.1`). Publish the matching public key as a TXT at
`<selector>._domainkey.<sending domain>` (verify the exact record shape the
signer/provider expects at execution).

**DKIM key custody — env or file only, never the database, never git.**
`MAIL_DKIM_KEY` is a credential: it lives in the instance's `.env` as a PEM or
a `file://` path to a key file held with the same care as `.env` itself
([`secrets-handling.md`](secrets-handling.md) §1b — it is listed there as a
secret present only when the feature is switched on — and §3e for rotation).
It is never stored in a database column, never committed, and its value never
appears in this runbook, a record table, a screenshot or a log excerpt. When
app-side signing is on, a leaked instance `.env` is a leaked signing key:
rotate the selector key and re-publish the public half (§3e), and revoke the
old key at the selector.

### 5. DMARC — measure, review the reports, then tighten

Ramp `p=none` → `quarantine` → `reject`. Publish at
`_dmarc.<sending domain>` (the organisational domain when sending
from the root; see §6):

```text
v=DMARC1; p=none; rua=mailto:<a mailbox that exists and is read>
```

Ramp, with a **rua review gate at each step** — do not advance on a date alone:

| Stage | Policy | Gate to the next stage |
| --- | --- | --- |
| 1. Measure | `p=none` | At least a week or two of aggregate reports read by a person: every legitimate source sending as the domain is inventoried (step 1, reconciled against the reports), aligned (`spf`/`dkim` pass with the From domain), and explained. Unknown sources are resolved, not ignored. |
| 2. Quarantine | `p=quarantine` (optionally `pct=` below 100 while watching) | A further report cycle with no legitimate mail quarantined; legitimate forwarded mail accounted for. |
| 3. Reject | `p=reject` | Stable quarantine stage; the record table (§9) carries both stage dates and the review notes. |

`p=none` only measures: jumping straight to `quarantine` or `reject` on a
domain that also receives forwarded mail can silently bin legitimate messages.
The `rua` mailbox must exist and be read — reports to a dead address are
dropped while the record still looks fine. DKIM alignment alone satisfies
DMARC under the default relaxed alignment (`adkim=r`), which is why on the
vendor instance SPF cost a reputation signal, not the DMARC verdict
(`deploy/README.md`, "DKIM alone satisfies DMARC here") — align both anyway.

### 6. Root domain is the default; a subdomain is a deliberate deviation

**Default: send from the root (apex) domain** — `MAIL_FROM_ADDRESS` and
`MAIL_DOMAIN` on the same root domain, SPF at `@`, DKIM selectors under it,
DMARC at `_dmarc` on it. This is the vendor instance's shape and the shape
`deploy/README.md` measured.

Use a subdomain only deliberately (for example, isolating bulk/campaign mail
reputation from transactional mail), and then keep the record set coherent for
that subdomain: its own SPF TXT and DKIM selector under the subdomain,
`MAIL_DOMAIN` set to the **subdomain exactly** — the application's alignment
guard treats a subdomain From against an apex `MAIL_DOMAIN` as a mismatch and
logs CRITICAL by design (`deploy/.env.deploy.example`, alignment note) — and a
DMARC policy that covers it (an organisational-domain record applies to
subdomains unless `sp=` says otherwise; publish an explicit subdomain DMARC
record when the subdomain gets its own ramp, and **verify at execution** which
record a checker reports for the subdomain).

### 7. Warm-up — guidance to verify at execution, not a proven schedule

A new domain/sender has no reputation, and bulk volume on day one is the
classic way to earn a spam folder. The guidance below is **verify at
execution**: confirm the provider's current warm-up guidance when the instance
is executed, and record what was actually sent in the record table. No volume
figure in this section is measured on a Sijilna instance.

- Send transactional mail first (password resets, notifications) to engaged,
  expected recipients; hold bulk campaign volume until the seed matrix (§8)
  passes.
- Increase volume gradually and consistently rather than in spikes; keep the
  From address, subject style and sending cadence stable while reputation
  builds.
- Watch bounces and complaints at the provider from the first send; a spike
  stops the increase, whatever the calendar says.
- Re-check the provider's own warm-up/reputation tooling at execution time
  and follow it over this paragraph where they differ.

### 8. Verify each record with `dig`, then prove placement with seeds

Record-by-record checks (substitute the instance's domain and selectors;
`$DOMAIN` and `$SELECTOR` below). The vendor instance's run of the same checks
is in `deploy/README.md`, "Verify, record by record".

```bash
# SPF: exactly one record, naming the provider include, ending in the qualifier.
dig +short TXT "$DOMAIN" | grep -c 'v=spf1'        # want: 1
dig +short TXT "$DOMAIN" | grep spf1               # want: every inventoried include present

# DKIM (provider delegation): each selector is a CNAME whose target serves a key.
dig +short CNAME "$SELECTOR._domainkey.$DOMAIN"
dig +short TXT "$(dig +short CNAME "$SELECTOR._domainkey.$DOMAIN" | head -1)"

# DKIM (app-side): the public key TXT exists at the selector.
dig +short TXT "$SELECTOR._domainkey.$DOMAIN"

# DMARC: published policy and the rua destination are what the ramp stage says.
dig +short TXT "_dmarc.$DOMAIN"

# MX unchanged unless mail hosting is being changed on purpose.
dig +short MX "$DOMAIN"
```

The same checks as a runnable, read-only script (no credentials, writes
nothing, exit 0 only when every requested check passes):

```bash
scripts/check-deliverability-dns.sh "$DOMAIN" \
  --expect-spf-include include:_spf.mx.cloudflare.net \
  --expect-spf-include include:spf.brevo.com \
  --dkim-selector brevo1 --dkim-selector brevo2 \
  --expect-dmarc-policy none
```

It prints one PASS/FAIL line per check (SPF count, includes and qualifier;
DMARC count, published `p=` and `rua`; each DKIM selector's signing path)
and the MX set as information. It never prints the provider ownership TXT
or DKIM key material — a key is reported by length only. Two Brevo shapes
measured on the vendor instance are handled: the delegated key TXT is a
bare `k=rsa;p=…` record with no `v=DKIM1` tag, reached through a second
CNAME hop (`brevo1` → `b1.…` → the provider's rotating target). Passing
this script proves the records are published as expected; it does not
prove placement, and `--expect-dmarc-policy` only compares against a stage
already approved after a `rua` review — the script ramp-tests nothing.

A record that resolves is not placement. Before claiming deliverability, run
the **Gmail/Yahoo/Outlook seed matrix** — one message per provider, sent
through the configured transport (`make mail-test MAIL_TO=…`, or the
in-container form in
[`secrets-handling.md`](secrets-handling.md) §2c), to a seed inbox you can
read at each provider:

| Seed inbox | Folder observed (inbox / spam / junk) | Date | Notes |
| --- | --- | --- | --- |
| Gmail | _record at execution_ | | |
| Yahoo | _record at execution_ | | |
| Outlook | _record at execution_ | | |

For each received seed, open the message source / "Show original" view and
file the **Authentication-Results** block. The pass conditions are all of:

- `spf=pass` (with the sending domain in `smtp.mailfrom` alignment shown);
- `dkim=pass` with `d=<sending domain>`;
- `dmarc=pass`;
- the relay's own acceptance (`250 2.0.0 Ok: queued as <id>` from
  `mail-test`) — necessary, never sufficient on its own;
- the message-id domain matches the sender domain (the Slice-1 alignment
  guard's concern; a `webkul.com` fallback shows up here first).

A green provider domain check is not a pass. The observed header block plus
the folder it landed in is the evidence — that is `crm-l5b.3`'s filing job,
per instance, into the table below.

### 9. Record, then monitor on a cadence

Append one row per instance to the record table when its seeds pass (until
then the row says what is still unproven). Never record secret values, key
material or the provider's account-identifying verification TXT here — read
those with `dig`, never paste them (`deploy/README.md`).

| Instance / sending domain | Provider (account owner) | SPF | DKIM (path + selectors) | DMARC stage + dates | Seed result (Gmail/Yahoo/Outlook) | Recorded |
| --- | --- | --- | --- | --- | --- | --- |
| Vendor instance — `mohamedlabs.com` | Brevo (vendor) | One TXT at `@` including `spf.brevo.com` alongside the pre-existing Cloudflare include, measured 2026-10-23 | Provider delegation: `brevo1`/`brevo2` CNAMEs, 2048-bit keys, measured 2026-10-23 | `p=none`, `rua` to the provider's DMARC address, published 2026-10-23; ramp not yet executed | **Inbox placement unproven** — only relay acceptance observed (see reconciliation below); seed matrix outstanding under `crm-l5b.3` | 2026-10-23 (`deploy/README.md`); DNS re-verified 2026-12-16 via `scripts/check-deliverability-dns.sh` — still one SPF TXT with both includes, both delegated DKIM keys live, DMARC still `p=none` with `rua`; seeds and the `rua` review remain outstanding under `crm-l5b.3`, so nothing here is new placement evidence |

Monitoring cadence after go-live:

- **Daily while DMARC is below `p=reject`** (and during warm-up): read the
  `rua` aggregate reports and the provider's bounce/complaint counts; a new
  unaligned legitimate source is a step-1 inventory miss to fix before the
  next ramp stage.
- **Weekly once at `p=reject` and stable**, **monthly** thereafter: re-run
  the §8 `dig` checks (records drift when a provider or DNS host changes
  something silently), and confirm the `rua` mailbox still exists and is read.
- **On any change** — provider, SMTP key (§3e rotation), egress IP, sending
  domain, DNS host: re-run steps 2–5 as applicable and one seed send; a `525`
  after a rotation is the allow-list, until proven otherwise.

## Reconciliation — "delivered" (crm-dto, 2026-10-23) vs "placement unproven" (deploy/README)

Two records from the same day read as if they contradict each other on whether
mail reached an inbox. Stated with their dates, they do not:

- **`crm-dto` close reason (closed 2026-10-23).** "Proven: real password-reset
  email delivered via the production broker + UserResetPassword path (branded
  template arrived), a real failed send logged ERROR 525 5.7.1, and
  `mohamedlabs.com` authenticated in Brevo (SPF includes `spf.brevo.com`, DKIM
  via `brevo1`/`brevo2._domainkey` CNAMEs, DMARC `p=none`)." Read literally,
  "delivered" and "template arrived" claim arrival.
- **`deploy/README.md`, "Deliverability records at Cloudflare" (measured
  2026-10-23).** "The only delivery claim proven here is that the relay
  accepted a message — an SMTP `250 2.0.0 Ok: queued as <id>`. These records
  make inbox placement possible; nobody has yet observed one of these
  messages arriving in an inbox, so placement stays unproven until someone
  reads the received message's own headers."

**Reconciled reading.** The `crm-dto` proof is of the *sending path*: the
production reset flow rendered the branded template and the relay accepted
the message (`250`), a failure mode (`525`) was shown to surface loudly
instead of silently, and the domain authenticated at the provider. "Arrived"
in that close reason means the rendered mail reached the relay — it is
summary shorthand in a close reason, not a header observation. The
`deploy/README.md` text is the detailed record of the same day and governs
the *placement* claim: **no inbox arrival at Gmail, Yahoo or Outlook has been
observed for the vendor instance**, and placement stays unproven until the
§8 seed matrix is executed and its Authentication-Results blocks filed
(`crm-l5b.3`). Neither statement is edited away: the close reason is history
and stays as written; this section is where a reader reconciles the two, and
`deploy/README.md` carries a pointer back here. No new live send was made to
settle this — a docs slice does not manufacture placement evidence.

## Sources

- `deploy/README.md` — "Configure a provider" (the `525` allow-list lesson),
  "Prove delivery" (`make mail-test`, relay acceptance vs inbox landing),
  "Deliverability records at Cloudflare" (measured 2026-10-23: SPF append,
  Brevo CNAME delegation, DMARC `p=none`, DKIM-alone-satisfies-DMARC note,
  record-by-record `dig` checks).
- Bead `crm-dto` close reason (2026-10-23) — the password-reset delivery proof
  and the `525` failure, reconciled above.
- `config/mail.php` and `deploy/.env.deploy.example` (Slice 1, `crm-l5b.1`) —
  `MAIL_DOMAIN` derivation and strict alignment, opt-in app-side DKIM keys.
- [`secrets-handling.md`](secrets-handling.md) §1b, §2c, §3e — DKIM key
  custody, the in-container mail proof, SMTP rotation and the `525` re-check.
- [`decisions-to-confirm.md`](decisions-to-confirm.md) D30 — provider/domain/
  account-owner decision, still open.
- Beads `crm-l5b` (parent acceptance: inbox arrival at Gmail and Outlook with
  externally validated records), `crm-l5b.3` (per-instance live proof that
  fills the record table above).
