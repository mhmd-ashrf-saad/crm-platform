# Decisions to confirm before anything is sent to a client

Every document in `docs/legal/` and `docs/ops/` marks commitments the operator has
not made with a **DECISION** block. This is the single checklist of them, with
what closing each one unlocks. **None of these may be filled in by an agent** —
each is a legal, commercial or operational commitment that only the owner can
make. Decisions that were settled are kept below the table instead of deleted, so
the record of what was asked and what was answered stays in one place.

Status column: `open` until the owner decides, then the date and where it was
written.

| # | Decision | Where it is stated | What it blocks | Status |
| --- | --- | --- | --- | --- |
| D1 | **Physical location of the server that will hold client data** in managed-hosting mode — provider, city, country | `legal/data-residency.md` §1 | Any managed-hosting contract and any residency clause. Also the DPA sub-processor table | open |
| D2 | **Vendor access control** — a named support administrator per client, disclosed use, disabled at the end | `legal/data-residency.md` §3 | The DPA's "support access is an instruction" clause being true rather than aspirational | open |
| D3 | **Backup policy per client** — frequency, off-host location and country, retention, whether the client holds the encryption key, who may restore | `legal/data-residency.md` §4, `legal/dpa.md` §5.4 | Every backup promise in the DPA and the terms; the nightly set's window is not even recorded in the repo today | open |
| D4 | **Legal review and controller/processor registration** under Egyptian PDPL (Law 151/2020) | `legal/data-residency.md` §5 | Any compliance statement. Until it exists the only true sentence is "legal review in progress" | open |
| D5 | **Support mailbox and severity-1 phone number**, plus what a client does if nobody answers for a business day | `ops/support-sla.md` §1 | Sharing the SLA at all — a blank contact field reads as a promise | open |
| D6 | **Support hours** — working days, start/end, Ramadan schedule, how holidays are announced | `ops/support-sla.md` §2 | The response targets, which are measured inside these hours | open |
| D7 | **Whether an out-of-hours option exists** and what it costs | `ops/support-sla.md` §2 | Any answer to "what if it breaks at night" | open |
| D8 | **SLA posture** — targets without credits, or a priced SLA with credits | `ops/support-sla.md` §3 | The severity table's contractual standing | open |
| D9 | **Ticketing system** — `bd`, or a shared mailbox with a fixed subject convention | `ops/support-sla.md` §7 | Giving a client a ticket id to quote | open |
| D10 | **Warranty period** after go-live (propose 30 days) | `legal/terms-of-service.md` §8.4 | Signing the terms | open |
| D11 | **Liability cap**, exclusions, per-year vs aggregate, non-excludable carve-outs | `legal/terms-of-service.md` §9.1, `legal/dpa.md` §10 | Signing anything. The DPA cap and the contract cap must be the same number | open |
| D12 | **Payment terms** — deposit, invoice date, due date, late-payment consequence | `legal/terms-of-service.md` §2.3 | The order form | open |
| D13 | **What happens to the data of a monthly-fallback client who stops paying after month 12** | `docs/sales/internal/pricing.md` §5 (existing owner TODO), `legal/terms-of-service.md` §2.3 | Offering the monthly model in writing | open |
| D14 | **Notice period** for non-renewal of maintenance or managed hosting | `legal/terms-of-service.md` §10.1 | The renewal clause | open |
| D15 | **Reinstatement rule** after lapsed maintenance, if any | `legal/terms-of-service.md` §10.4 | The honest answer to "we'll come back next year" | open |
| D16 | **Governing law, forum, contract language, escalation step** | `legal/terms-of-service.md` §11.1 | Signing | open |
| D17 | **Vendor legal name, registration and address** | `legal/dpa.md` Annex, `legal/terms-of-service.md` Annex A | Any signature block | open |
| D18 | **Whether an on-site audit right is conceded** to a large buyer, and at what price | `legal/dpa.md` §9.2 | Enterprise DPA negotiation | open |
| D19 | **Who notifies the Egyptian Data Protection Centre** on a breach, and in what period | `legal/dpa.md` §7.3 | The breach clause | open |
| D20 | **Retention of sales/support correspondence and of accounting records** | `legal/privacy-notice.md` §4 | The privacy notice | open |
| D21 | **Rights-request response times** (propose: acknowledge 5 business days, act within 30) | `legal/privacy-notice.md` §5 | The privacy notice and the terms | open |
| D22 | **Sub-processor change notice period** (propose 30 days) | `legal/dpa.md` §6.2 | The sub-processor clause | open |
| D23 | **Deletion window on termination** (propose 30 days) and the certificate format | `legal/dpa.md` §8.2, `ops/incident-response.md` §7 | The termination clause | open |
| D24 | **Whether disk-level encryption is applied at the host**, and by whom | `legal/dpa.md` §4 | The security annex | open |
| D25 | **Security annex for large clients** — MFA or a compensating control, patch SLA in days, whether a penetration test is bought | `legal/dpa.md` §4 | Any buyer with a security questionnaire. Each item changes the price | open |
| D26 | **The server requirement list as a contractual minimum** — vCPU, RAM, disk, PHP 8.3+, MySQL 8.4 | `legal/terms-of-service.md` §3.1 | A client-hosted contract; the numbers exist in the deployment material but are not stated as a minimum | open |
| D27 | **Where does the off-host recovery copy of each client instance's `.env` and `APP_KEY` live, and is it encrypted?** Getting this wrong is the one loss with no recovery: a dump restored without the matching `APP_KEY` is a site that boots and shows garbage. Custody of the key is a different decision from the backup set that carries it | [`secrets-handling.md`](secrets-handling.md) §1e (DECISION) | D3, which is not honest if nobody holds the key that makes the backup readable | open |
| D28 | **Is `APP_KEY` ever rotated on a client instance, and on what trigger — a leak only, or a schedule?** There is no re-encryption command in this repository, so a rotation destroys every encrypted column unless the old key is kept: the Google OAuth tokens survive as rows and are unrecoverable, and every user is logged out. A scheduled policy without a re-encryption step is a promise the code cannot keep; the honest choice today is leak-only | [`secrets-handling.md`](secrets-handling.md) §3c (DECISION) | Any written rotation schedule, and the incident-response answer to "was the key rotated?" | open |
| D29 | **Does a client instance keep a usable `DB_ROOT_PASSWORD` after initialisation, or is it rotated away to a value held only in the operator's store rather than in `.env`?** Both are defensible and the repository records neither. Rotating it off the instance removes a standing privilege from a web-facing host; keeping it is what the documented restore path actually needs | [`secrets-handling.md`](secrets-handling.md) §3d (DECISION) | The restore procedure (`incident-response.md` §5) and the backup runbook, which both read that password | open |
| D30 | **Which SMTP provider and which sending domain does each client instance use, and who owns the account — the vendor or the client?** The deliverability of every lead notification rides on that domain's reputation, and an account owned by the wrong party is one a client cannot revoke and the vendor cannot hand over | [`secrets-handling.md`](secrets-handling.md) §3e (DECISION); per-instance procedure and default in [`email-deliverability.md`](email-deliverability.md) (D30 stays open there too — the runbook executes against a stated default, it does not decide this) | The mail section of the handover sheet, and the claim that the client's accounts are the client's | open |
| D31 | **What monitored inbound mailbox address does each client instance use?** Inbound mail fails silently when the credential stops working: with no named address there is no answer to "where did the email go" and nobody to notice it stopped | [`secrets-handling.md`](secrets-handling.md) §3f (DECISION) | Any inbound-mail statement in the client manual, and the per-client handover sheet | open |
| D32 | **Does the operator retain a client's administrator password after handover, or is it changed to one only the client holds?** Retaining it is remote access nobody granted; surrendering it means the vendor cannot support the instance without being given access each time. Whatever is chosen must be the same answer in the DPA's support-access clause | [`secrets-handling.md`](secrets-handling.md) §3h (DECISION) | `legal/data-residency.md` §3 and the DPA clause that says support access is an instruction, not a default | open |
| D33 | **Where are each client's secret values stored at all** — a named password manager, an encrypted file, a hardware token? Nothing in this repository records a store, so every rotation instruction ends at "put it somewhere safe", which is not an instruction | [`secrets-handling.md`](secrets-handling.md) §4c (DECISION) | Every rotation and leak-response procedure; D27, D29, D30 and D32 all assume an answer | open |
| D34 | **Which `.env` mode and ownership is authoritative — `640` owner `deploy-user` group `33`, or `600` owner `uid 33`?** Both are group- or owner-readable only and both boot, so neither value was ever the defect: four documents each named one value without saying which instance they described. **New instance: `640`, owner the deploy user, group `33`; the existing live instance: `600` owned by uid `33`, the accepted exception** | `deploy/README.md`, `deploy/provision-instance.sh` (`harden_env_file`), `.agents/context/operations/deployment-homelab.md`, [`security-review.md`](security-review.md) F15, [`../legal/data-residency.md`](../legal/data-residency.md) §3 | Provisioning any second client instance, and any security questionnaire that asks how the secret file is protected | 2026-12-01 — resolved, `crm-st3`, below |
| D35 | **Does ETA e-invoicing ship in v1, or as a later paid add-on?** It is not a differentiator this product can sell yet, and it is a compliance surface — certificate-signed documents accepted by the Egyptian Tax Authority — not a feature toggle. **Later paid add-on: not in v1, no roadmap date, built when a signed client needs it** | this file, [D35 below](#d35--eta-e-invoicing-is-a-later-paid-add-on-not-a-v1-differentiator); the v1 position is [`../sales/internal/pricing.md`](../sales/internal/pricing.md) §1 | Any scope conversation that could read as a v1 promise, and the price of the add-on | 2026-12-01 — decided, `crm-ytp`, below |

D27–D33 remain open and no agent may answer them. D34 was a documented
contradiction rather than a missing value and D35 was a scope question, and the
operator settled both on 2026-12-01; each is kept below with the decision and with
how the documents were reconciled to it.

## Resolved — kept instead of deleted

### D34 — the `.env` mode has two cases, and they differ on purpose

Settled by the operator on 2026-12-01, recorded on `crm-st3`, and carried by the
commit `docs(ops): settle the env-file mode and record the ETA e-invoicing
decision`.

**A new instance is `640`, owned by the deploy user, group `33` (`www-data`).**
That is what `deploy/provision-instance.sh`'s `harden_env_file()` writes and then
re-asserts — `chmod 640` at `:836`, `chown <deploy-uid>:33` at `:841`, gid and
mode re-read and failed on at `:847-851` — and what `deploy/README.md` step 4
prescribes. Both readers are satisfied for a different reason: the FPM user (uid
33) reads the file through the group, and `docker compose` interpolates
`deploy/.env` as the deploy user who owns it.

**The existing live instance keeps `600` owned by uid `33` as the accepted
exception.** uid 33 reads it through ownership rather than the group, the
instance has booted that way, and nobody gains anything by churning a live secret
file during an incident. Its price is the recorded one-time host-side step: a
deploy runs as the deploy user and `docker compose` interpolates `deploy/.env`,
so a uid-33-owned file makes the deploy die with `open
/opt/sijilna/app/deploy/.env: permission denied` until the host step in
`.agents/context/operations/deployment-homelab.md` ("First-boot failure that
actually happened") is run — which is exactly what brings the file to
`mohamed:www-data 640`, the value measured there on 2026-11-30. Both forms are
live-acceptable; neither is a defect to chase mid-incident.

Neither case is ever `644`, and neither is converted into the other to make the
documents look tidy: do not widen a live `600` uid-33 file, and do not provision a
new instance to `600` because that is what the old one happened to have. The four
documents named in the row now each say which case they describe:
`deploy/README.md` ("The .env mode has two cases"),
`.agents/context/operations/deployment-homelab.md` (the env-file row and the
first-boot section), `docs/ops/security-review.md` F15, and
`docs/legal/data-residency.md` §3. `deploy/provision-instance.sh` was not
changed: the decision confirmed that `harden_env_file()` already implements the
new-instance value.

**Not proved, and recorded as not proved.** The bead asked for the chosen value on
a real instance — `ls -l` on the file, plus the app container booting and serving
a page. That half was **not performed**: the live instance is not reachable from
the machine that wrote this (`crm.mohamedlabs.com` resolves to Cloudflare IPv6
only and answers `000`), and this checkout is not containerised. What is proved is
the source and the documents: `harden_env_file()` sets and re-checks mode `640`
with gid `33`, and every document here now names its case.

### D35 — ETA e-invoicing is a later paid add-on, not a v1 differentiator

Decided by the operator on 2026-12-01, recorded on `crm-ytp`, and carried by the
commit `docs(ops): settle the env-file mode and record the ETA e-invoicing
decision`. Nothing is built or promised in v1, and no build bead is opened on the
strength of a roadmap intention.

**What the integration involves**, so nobody scopes it from the word "invoicing":
an ETA sandbox account and client credentials on `invoicing.eta.gov.eg`; issuing
documents as signed JSON — UUID, internal ID, date and time, the seller's taxpayer
registration number, an activity code, line items with tax codes and rates — with
a document-level signature made from a certificate ETA issues rather than one we
generate; submission through the document and submission APIs; polling submission
status and reconciling accepted, rejected and cancelled documents; and the master
data behind all of it — taxpayer registration number, activity code,
branch/address identifiers and item codes per client — which is a settings surface
this product does not have. A quote is not an invoice: the quote entity here has
none of those fields, and no invoice entity exists in the codebase.

**Why it is not in v1**, in the order the reasons bind. There is no client instance
to validate against — an integration whose value is "the authority accepted this"
cannot be proved without a real taxpayer's real documents, and the product is
pre-first-client. The compliance surface is large relative to the need: signature
certificates, an approval flow that forbids editing an approved document (a
correction is a separate credit note), status reconciliation, retention. And it is
not the differentiator being sold: this is a sales register, and the v1 documents
say plainly that it is not accounting and has no tax-authority connection — which
stays true, because "add-on later" is not a v1 capability.

**What triggers building it:** a signed client who needs e-invoicing, priced as a
paid add-on in that contract. Not a roadmap date, not "in a later version" said in
a meeting, and not a differentiator on the offer sheet.

**Cost: the shape of the work, not a number.** No price is set and none may be
quoted until the sandbox integration is scoped. The work items are the invoice and
credit-note entities with their line-level tax fields; per-instance ETA
credentials and certificate storage, which is a second secret to protect and is
covered by D27 and D33; the signing and submission client with retry and
idempotency; status polling with a reconciliation view; the reference-data
settings; and the audit trail an approved document requires. The unknowns are the
certificate onboarding path, how far ETA revises the schema, and whether a
rejected document can be corrected in place or must be reissued — each of which
moves the estimate by a multiple, which is why this line has no number in it.

**Operator action, not taken here:** if the customer-facing material should carry
it as roadmap, that line belongs in `docs/sales/` — a working set this change does
not touch. Nothing there needs correcting today: `docs/sales/internal/pricing.md` §1, the
meeting cheat sheet and the target list all state the v1 position, which this
decision leaves unchanged.

## Decisions that are *not* the owner's — they are engineering findings

These need a bead, not a signature. They are listed in
[security-review.md](security-review.md) §4 items 6–11: security headers, the
session cookie flag, the `.env.example` debug trap, the unvalidated `file`
attribute upload, the missing ACL guards on mass delete and export, and the
API token endpoints, which shipped in `crm-wbjd` with `docs/integrations/api.md`
(keep the `api` guard absent until F1 is patched).

## Already decided — do not re-litigate

Recorded so this file does not reopen settled ground:

- The commercial model: perpetual licence + paid setup + **mandatory** annual
  maintenance, managed hosting optional (`docs/sales/internal/pricing.md` §2).
- Hosting is **not** the default: it was rejected because it contradicts the claim
  that the database sits on the client's server.
- The product is a sales register, not accounting: no e-invoicing, no tax
  authority integration **in v1** (`docs/sales/internal/pricing.md` §1). ETA e-invoicing
  is a later paid add-on, never a v1 promise — D35 above.
- The restore rehearsal is **outstanding**, and until it is done no restore time is
  quoted to a client (`ops/incident-response.md` §6).
