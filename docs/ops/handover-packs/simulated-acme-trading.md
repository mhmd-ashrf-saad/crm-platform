# Handover pack — Acme Trading (simulated client)

> **SIMULATED.** This pack was produced by working
> [`client-onboarding.md`](../client-onboarding.md) once against a simulated
> client. Every value below marked *(simulated)* is a placeholder showing
> the shape of the evidence, not a fact about a real instance: there is no
> Acme Trading instance, no such hostname and no such certificate. The run
> proves the checklist can be completed end to end and what its output
> looks like; it is not evidence that any real client went live.

## Completed checklist

| # | Item | Disposition | Evidence recorded |
| --- | --- | --- | --- |
| 1 | Domain and DNS | simulated | Hostname `crm.acme-trading.example` *(simulated)*; the completed checklist records the resolver answer for it at handover time |
| 2 | TLS | simulated | Certificate for the hostname *(simulated)*; `APP_FORCE_HTTPS=true` in the instance `.env` per `deploy/.env.deploy.example`; HTTPS probe of `/admin/login` recorded at handover |
| 3 | Hosting and provisioning | simulated | Provisioned by `deploy/provision-instance.sh` *(simulated run)*; `make status` green against the instance recorded at handover |
| 4 | Branding | simulated inputs captured; live apply blocked | Product name, logo and palette supplied by the simulated client and recorded: name `Acme Trading` *(simulated)*, logo asset held by the operator, never committed. Applying a per-client brand by configuration is the mechanism bead `crm-xj8`, not yet on this branch, so this item is **blocked** for a live apply and simulated for its inputs — recorded inputs alone are not "applied" |
| 5 | Administrator account and password policy | simulated | Account created by `scripts/create-admin.php` from the environment *(simulated)*; administrator sign-in checked; password handed over out of band — the value appears nowhere in this pack |
| 6 | Users and roles | simulated | User/role list recorded by name and role only *(simulated names)*: one administrator, sales staff on the sales role; no shared daily-use administrator |
| 7 | Mail configuration | simulated | `MAIL_*` set in the instance `.env` only *(simulated)*; one real outgoing mail delivered through the relay, recorded by subject and date; scheduled tasks and queue checked as the same item, since both fail silently |
| 8 | Backup schedule | simulated | Nightly backup and retention in place per [`incident-response.md`](../incident-response.md) *(simulated)*; first backup artefact named by date with its verification result recorded — an unverified backup would be recorded as unverified |
| 9 | Data import | simulated | Opening data imported with its counts recorded *(simulated counts)*, or an explicit starts-empty choice recorded; a dry run would be recorded as a dry run |
| 10 | Training session | simulated | Session held *(simulated date and attendees)*; topics and the client guide handed over recorded by name |
| 11 | Support channel | simulated | Per-client handover sheet rows completed from [`support-sla.md`](../support-sla.md) §9 *(simulated channel values)*; any `DECISION` still open in [`decisions-to-confirm.md`](../decisions-to-confirm.md) is named unpromised, not filled in by invention |
| 12 | Statement of what was promised, and the pack | simulated | Statement below; pack contents listed at the end of this file |

## Statement of what was promised (simulated)

For the simulated client: one CRM instance at the hostname above, the
administrator and user accounts listed, mail sending through the configured
relay, nightly backups with the retention in `incident-response.md`, one
training session, and support through the channel in the handover sheet.
Nothing beyond that list was promised; support hours and severity targets
are only those the handover sheet's closed decisions state.

## Pack contents

The pack handed to the simulated client consists of, in order:

1. This completed checklist.
2. The instance address and its version-probe result.
3. The administrator handover note — recorded as handed over out of band;
   it contains no password and no key.
4. The user and role list (names and roles only).
5. The mail evidence line (subject and date of the delivered test mail).
6. The backup evidence line (first artefact name, date, verification result).
7. The training record (date, attendees, topics) and the client guide.
8. The completed support handover sheet from `support-sla.md` §9.
9. The statement of what was promised, above.

Checked before handover: the pack contains no password, `APP_KEY`,
database credential or mail credential, and every simulated value is
labelled simulated.

## What this run does not prove

- It does not prove a real instance was provisioned, reached over TLS, or
  branded: items 1–4 and 6–11 are simulated dispositions, and item 4's
  live apply remains blocked on the per-client branding mechanism.
- It does not close any `DECISION` in `decisions-to-confirm.md`; a real
  handover fills those from the operator's decisions, never by invention.
