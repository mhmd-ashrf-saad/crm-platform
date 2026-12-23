<!-- Context: errors/navigation.md | Priority: high | Version: 1.4 | Updated: 2026-12-21 -->

# Errors

Failures that actually happened on this checkout, with the symptom, the cause
and the check that catches each one.

## Files

| File | Topic |
| ---- | ----- |
| [lands-from-experience.md](lands-from-experience.md) | Eight diagnosed failures: dangling storage symlink, hardcoded credential, DB name mismatch, installer hang, unanchored `pkill`, tracked cache file, read-only-store illusion, cached-config guard/wipe disagreement |
| [installer-ignores-env-override.md](installer-ignores-env-override.md) | The 2026-11-08 incident: `sijilna:install` discards `DB_DATABASE` and ran `migrate:fresh` against the live `sijilna` database |
| [shared-evidence-directory-deleted.md](shared-evidence-directory-deleted.md) | The 2026-11-09 deletion of `storage/backups/`: an `rm -rf` of shared screenshot evidence and the in-checkout recovery dump, and the delete-only-what-you-created rule |
| [artisan-as-root-breaks-storage.md](artisan-as-root-breaks-storage.md) | `docker compose exec` enters as root, artisan writes `0:0` cache directories, and every uid-33 artisan command then fails with `Permission denied` |
| [observability-alert-traps.md](observability-alert-traps.md) | Health failures reported as error events (1,440/day at a 60 s poll) and cron monitors on a command that fails by design (288/day) |
| [nginx-caches-upstream-ip.md](nginx-caches-upstream-ip.md) | A recreated `app` container gets a new IP, nginx keeps proxying to the old one, and `/admin/login` 502s until `nginx -s reload` |
| [brevo-smtp-unauthorized-ip.md](brevo-smtp-unauthorized-ip.md) | The SMTP key's authorized-IP restriction makes Brevo answer `525 5.7.1 Unauthorized IP address`; synchronous `CampaignMail` sends now log `ERROR` and fail `campaign:process` (older queued builds piled `CampaignMail` rows into `failed_jobs`) |
| [dashboard-kpi-percentages.md](dashboard-kpi-percentages.md) | `getPercentageChange()` renders a zero baseline as `100%` and a zero current as `−100%`, so window choice alone decides whether every KPI card looks broken |
| [ci-playwright-red-blocks-deploy-tag.md](ci-playwright-red-blocks-deploy-tag.md) | A red `Admin \| Playwright Tests` run silently blocks the `deploy-<sha>` tag, so `main` never reaches the homelab; the five failure classes the Twenty-clone swap exposed |

## Related

- Workflow rules derived from these failures → [../guides/agent-workflow-rules.md](../guides/agent-workflow-rules.md)
