# Ops — runbooks and reviews

Status: **internal working documents**, except
[`support-sla.md`](support-sla.md), which is the one file in this folder written to
be shared with a client — and only after its `DECISION` blocks are filled in
([`decisions-to-confirm.md`](decisions-to-confirm.md)).

## What is in this folder

| File | What it is | Share with a client? |
| --- | --- | --- |
| [`support-sla.md`](support-sla.md) | The support channel, hours, severity table with response and resolution targets, in/out of scope, the report template the client fills, the per-client handover sheet | **Yes**, once D5–D9 are closed |
| [`incident-response.md`](incident-response.md) | What happens in the first five minutes, who is told in what order, the known total-loss vectors, the restore procedure with its verification, the nightly backup and its enforced retention, the rehearsed restore with measured counts and timings, the deletion-on-termination procedure, the after-action review | **Partly** — §2 (who is told, within what time) is quotable; the rest is ours |
| [`security-review.md`](security-review.md) | Source review plus `composer audit --locked` results: 16 advisories across 9 packages (1 critical, 6 high, 7 medium, 2 low), the config and authorisation findings, and the fix list with exact commands | **Yes, in summary** — a security questionnaire is answered from §2 and §3. Do not hand over the full file without a fix date |
| [`secrets-handling.md`](secrets-handling.md) | Every secret the product holds, per-instance provisioning, per-secret rotation with its blast radius, access control, leak response, the operator checklist | **No** — it names every key and what rotating it breaks |
| [`email-deliverability.md`](email-deliverability.md) | The canonical ordered per-instance checklist for inbox placement: sender inventory and provider IP allow-list before the first send, single-record SPF append, DKIM path choice and key custody, the DMARC `p=none` → `quarantine` → `reject` ramp with `rua` gates, root-vs-subdomain default, seed matrix and Authentication-Results checks, monitoring cadence, and the per-instance record table | **No** — operator DNS/provider procedure; live proof is filed per instance under `crm-l5b.3` |
| [`decisions-to-confirm.md`](decisions-to-confirm.md) | The one checklist of commitments the owner has not made, with what closing each unlocks, plus the ones already decided and how the documents were reconciled to them | No |
| [`ci-workflows.md`](ci-workflows.md) | The CI workflow reference | No |
| [`demo-dataset.md`](demo-dataset.md) | The demo seeder: the one command, what its wipe destroys and spares, the demo accounts, the clear-text credentials file and its stale-file warning, the coverage counts, the full reset procedure | **No** — §4 names the file holding every demo password |
| [`public-demo.md`](public-demo.md) | The public demo instance: the guarded scheduled reset (`sijilna:demo-reset`), the no-outbound-mail guarantee, the deploy delta, how to inspect that no real data is stored, and the operator-owned remainder (second instance, DNS/tunnel, verification) | **No** — §5 names the file holding every demo password |
| [`roles-and-permissions.md`](roles-and-permissions.md) | The three seeded roles (Administrator, Manager, Restricted User), the permission matrix for modules, delete and export, the per-user data scope each role is paired with, and how the matrix is verified | **No** |
| [`upgrades.md`](upgrades.md) | What a version bump contains, the measured downtime of each upgrade step, how to prove which version an instance runs without a login, and how a rollback reaches you | **Yes** |
| [`client-onboarding.md`](client-onboarding.md) | The go-live checklist (domain/DNS, TLS, hosting, branding, administrator and password policy, users/roles, mail, backups, data import, training, support channel, statement of what was promised) and the handover pack it produces | The checklist is internal; the pack it produces is shareable |
| [`handover-packs/simulated-acme-trading.md`](handover-packs/simulated-acme-trading.md) | The checklist completed once for a simulated client, producing its handover pack — the evidence the checklist works end to end | No — it is a labelled simulated run, not a client document |

Companion documents: [`../legal/`](../legal/) for the privacy notice, DPA, terms
and data-residency statement.

## The rule these documents are held to

**Nothing may be claimed that is not traceable to a file in this repository.** In
practice that means `docs/client-guide/_internal/facts.md`, `README.md`, the
`.agents/context/` knowledge base, or the code and config being cited. Each
document ends with a `Sources` section listing what it was built from.

A statement that is a target rather than a fact is written as a target, and a
commitment the owner has not made is written as a **DECISION** block, never as a
default. Two examples that must not be softened:

- **A restore has been rehearsed on this checkout (2026-11-09), and that is all.**
  The rehearsal and its measured timings are in
  [`incident-response.md`](incident-response.md) §6. It has not been done for a
  client instance, and there is still **no copy of any dump off this host**, so no
  restore time is quoted as a commitment and no backup is described as offsite.
- **This is a one-operator business.** No document here promises 24/7 cover, an
  uptime percentage, or a fix time the operator cannot control
  ([`support-sla.md`](support-sla.md) §5).

## The two failures that produce no error

Worth repeating here because both look like a working system: **scheduled tasks**
and **the queue**. Without `schedule:run` no inbound mail arrives and no campaign
sends, and every screen stays healthy
(`docs/client-guide/ar/16-limits-and-provider.md`). And **deleting
`storage/installed`** makes the next container start ask the installer to build
the schema; it refuses on a database that holds an administrator row, so the
container exits 1 and crash-loops until the marker is recreated with
`touch storage/installed`. The instance is down, not wiped
(`.agents/context/operations/deployment-homelab.md`).

## Related runbooks outside this folder

- `scripts/README.md` — provisioning, and the backup/verify/rehearse scripts.
- `deploy/README.md` — deployment, rollback, drills.
- `Makefile` — the sanctioned command surface (`make` with no arguments lists it).
- `AGENTS.md` — hard rules; `.agents/context/operations/` — the operation of this
  checkout and the homelab demo.
