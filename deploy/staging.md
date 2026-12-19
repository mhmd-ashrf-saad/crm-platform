# Staging instance and release rehearsal

Staging is the second instance documented in
[README.md](README.md) under "Second instance": project `sijilna-test`,
hostname `crm-test.mohamedlabs.com`, loopback port `3103`, database
`sijilna_test`. It exists so a release, and a reported bug, can be rehearsed
somewhere that is not a paying client's instance.

This file is the config-difference list the staging bead asks for, plus the
rehearsal procedure. The credential-free part of a rehearsal is automated in
[staging-rehearsal.sh](staging-rehearsal.sh); the part that needs an operator
(DNS, the Cloudflare Tunnel, a second stack on the host, real mail
credentials) is listed as operator steps, never simulated as done.

## Configuration differences: production vs staging

Production below means the homelab instance as `docker-compose.yml` defaults
resolve it (project `sijilna`, port `3102`, hostname
`crm.mohamedlabs.com`). Staging is the same file with the seven identity keys
set in its own `deploy/.env`, which `provision-instance.sh` writes.

| Area | Production | Staging | Difference? |
| --- | --- | --- | --- |
| Compose project | `sijilna` (defaults, keys absent) | `sijilna-test` | Yes — identity, by design |
| Containers | `sijilna-db`, `sijilna-app`, `sijilna-worker`, `sijilna-web` | `sijilna-test-db`, `sijilna-test-app`, `sijilna-test-worker`, `sijilna-test-web` | Yes — identity, by design |
| Image | `sijilna-app:latest` | `sijilna-test-app:latest` | Yes — identity, so a staging build cannot retag the live image |
| Data volume | `sijilna-db-data` | `sijilna-test-db-data` | Yes — separate MySQL data directory |
| Published port | `127.0.0.1:3102` | `127.0.0.1:3103` | Yes — loopback only in both cases |
| Hostname / `APP_URL` | `crm.mohamedlabs.com` | `crm-test.mohamedlabs.com`, `https://crm-test.mohamedlabs.com` | Yes |
| Database | `sijilna` (template default) | `sijilna_test` | Yes — fresh, empty at first boot |
| Session cookie | `sijilna_session` | `sijilna_test_session` | Yes — per-instance namespace |
| Services | `db` (MySQL 8.4), `app` (PHP-FPM), `worker` (`queue:work`), `web` (nginx) | Same four services, same build | No |
| TLS | Cloudflare Tunnel terminates TLS at the edge; nginx receives plain HTTP on loopback; `APP_FORCE_HTTPS=true` | Same pattern, its own tunnel ingress rule and DNS record | No, once the operator adds the rule and record |
| Queue | `worker` service running `queue:work` against the `database` connection | Same | No |
| Scheduler | Host systemd `sijilna-schedule.timer` execs `schedule:run` into the **production** `app` container only | **None by default** — the shipped unit hardcodes `/opt/sijilna/app` | **Yes — stated difference.** Staging needs its own unit (different checkout and project) installed by the operator, or scheduled work is unrehearsed |
| Cache / session drivers | `file` / `file` (no Redis in this stack) | Same, from `.env.deploy.example` | No |
| Environment | `APP_ENV=production`, `APP_DEBUG=false`, `APP_FORCE_HTTPS=true`, `APP_TIMEZONE=Africa/Cairo`, `APP_LOCALE=ar`, `APP_CURRENCY=EGP` | Same values written by `provision-instance.sh` from the same template | No |
| Mail | Brevo SMTP (`smtp-relay.brevo.com`), per-instance credentials in `.env` | Same transport, but it needs **its own** SMTP key and a verified sender; the template's empty credentials prove nothing | **Yes — stated difference.** Never reuse the production key on staging; a rehearsal that sends real mail sends it as staging's identity |
| Backups | Nightly restic run stages `/opt/sijilna` and dumps `sijilna` | **Not backed up** — `/opt/homelab/homelab-backup.sh` does not know `sijilna-test` or `sijilna_test` | **Yes — stated difference.** Extend the backup job before staging holds anything worth keeping |
| Release pipeline | `deploy.sh` (tag → timer → health gate → rollback) hardcodes the production identity | **No automatic deploy.** Re-running `provision-instance.sh` is the update path | **Yes — stated difference.** A staging rehearsal therefore exercises the provisioning/update path, not `deploy.sh`; the production-only steps (tag timer, rollback tag) are rehearsed only by reading `deploy.sh` against a staging-shaped checkout |
| Monitoring | Uptime Kuma monitor for `crm.mohamedlabs.com` only | **None by default** | **Yes — stated difference.** Add a monitor for the staging hostname if its downtime should page anyone |
| Memory ceilings | `deploy/docker/` sized for one stack on a 4 GB host (~470 MB RSS per stack) | Same ceilings, shared host | **Yes — stated difference.** Lower `pm.max_children` in the repository before adding the second stack, per README "What is NOT automated" |
| Data | Live client data | Fresh install; seed or a sanitized copy is the operator's choice | Yes — deliberately not a copy of live data |

Everything not listed as a difference is the same by construction: one compose
file, one image build, one `.env` template, one provisioning script.

## Rehearsal procedure

Credential-free (any checkout, writes nothing except an optional report file
the caller names):

```bash
bash deploy/staging-rehearsal.sh                  # syntax + provision --dry-run + compose render + live probes if staging answers
bash deploy/staging-rehearsal.sh --require-live   # also fail when the live probes fail
bash deploy/staging-rehearsal.sh --identity       # print the resolved staging/production identities only
bash deploy/staging-rehearsal.sh --report /path/to/report.txt
```

The script never provisions, builds, starts, stops or destroys anything, never
touches DNS or the tunnel, and never runs a migration. It reports `SKIP` for
the live probes when staging is not provisioned yet; a `SKIP` is recorded as
outstanding operator work, not as a pass for the whole bead.

Operator steps that turn the dry run into a real staging instance and a real
release rehearsal, in order:

1. Provision: run the `provision-instance.sh` command in README "Second
   instance" without `--dry-run`, with a real `SIJILNA_ADMIN_PASSWORD` chosen
   by the operator. Remove the admin pair from the staging `.env` after the
   first boot.
2. DNS and tunnel: add the proxied `crm-test` CNAME and the ingress rule above
   the catch-all (README "Second instance"). Until then staging answers only
   on `http://127.0.0.1:3103`.
3. Verify as in README "Verify the second instance": loopback listener, both
   HTTP codes, the four `sijilna-test` containers, the live instance's
   containers untouched, `users` row count, then a real login.
4. Scheduler and backups: install a staging scheduler unit and extend the
   backup job, or record both as accepted differences in the rehearsal report.
5. Mail: configure staging's own SMTP credentials and prove delivery with
   `scripts/mail-test.php` inside the staging `app` container.
6. Rehearse one full release on staging: take a real change (a tag or the
   branch to be shipped), update staging by re-running
   `provision-instance.sh`, re-verify (step 3) plus one workflow that touches
   the change, and record the wall-clock time, the version rehearsed, and the
   result. Only then ship the same version to a client.
7. File the rehearsal report (script output with `--require-live`, the
   wall-clock time, and any step above that was skipped) with the release.

A rehearsal on an unprovisioned staging identity — dry-run and compose render
only — is evidence that the identity resolves and collides with nothing. It
is not evidence that staging exists or that a release was rehearsed.
