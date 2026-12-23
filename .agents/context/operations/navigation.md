<!-- Context: operations/navigation.md | Priority: high | Version: 1.4 | Updated: 2026-12-04 -->

# Operations

How this checkout is provisioned, served, stored and reset on this machine.

## Files

| File | Topic |
| ---- | ----- |
| [environment-and-deployment.md](environment-and-deployment.md) | Branch model, Docker container and named volume, port, dev server, secrets, NTFS mount |
| [deployment-homelab.md](deployment-homelab.md) | The live demo deployment on the homelab: four containers, loopback port 3102, tunnel route, boot sequence and its idempotency marker, the `/up` dependency check and Sentry, the queue worker and the systemd scheduler, open risks |
| [deployment-homelab-runtime.md](deployment-homelab-runtime.md) | The ceilings that deployment runs inside and the failures it produced: container RSS, MySQL buffer pool and connection cap, `pm.max_children`, the `.env` permission restart-loop, the Arabic-locale mPDF temp dir |
| [provisioning.md](provisioning.md) | `scripts/provision-dev.sh` flags and guards, `scripts/create-admin.php`, second install, `APP_KEY` rotation |
| [database.md](database.md) | Live vs test database, migration and data-patch locations, `db-reset` guards, the nightly backup regimen (`make backup`/`-verify`/`-rehearse`), its retention and its schedule |
| [demo-dataset.md](demo-dataset.md) | The demo seeder: what the wipe destroys, the reserved-domain user boundary, demo accounts and their roles, the clear-text credentials file, idempotency |
| [brand.md](brand.md) | Product name and Arabic form, domain, approved tagline and its placement, palette roles, logo asset paths, Arabic font and licence |
| [app-timezone.md](app-timezone.md) | `APP_TIMEZONE` as one value across the templates, the config default and both CI workflows; the `app-timezone` meta a test reads; why a live instance is not migrated |

## Related

- Canonical detail: `scripts/README.md`
- Deployment runbook: `deploy/README.md`
- Command surface: `Makefile` (`make`)
- Config: `.env` (gitignored), `.env.example`
- Brand assets and palette detail: `brand/`
