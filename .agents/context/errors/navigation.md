<!-- Context: errors/navigation.md | Priority: high | Version: 1.1 | Updated: 2026-11-30 -->

# Errors

Failures that actually happened on this checkout, with the symptom, the cause
and the check that catches each one.

## Files

| File | Topic |
| ---- | ----- |
| [lands-from-experience.md](lands-from-experience.md) | Eight diagnosed failures: dangling storage symlink, hardcoded credential, DB name mismatch, installer hang, unanchored `pkill`, tracked cache file, read-only-store illusion, cached-config guard/wipe disagreement |
| [installer-ignores-env-override.md](installer-ignores-env-override.md) | The 2026-11-08 incident: `krayin-crm:install` discards `DB_DATABASE` and ran `migrate:fresh` against the live `krayin` database |
| [shared-evidence-directory-deleted.md](shared-evidence-directory-deleted.md) | The 2026-11-09 deletion of `storage/backups/`: an `rm -rf` of shared screenshot evidence and the in-checkout recovery dump, and the delete-only-what-you-created rule |
| [artisan-as-root-breaks-storage.md](artisan-as-root-breaks-storage.md) | `docker compose exec` enters as root, artisan writes `0:0` cache directories, and every uid-33 artisan command then fails with `Permission denied` |
| [observability-alert-traps.md](observability-alert-traps.md) | Health failures reported as error events (1,440/day at a 60 s poll) and cron monitors on a command that fails by design (288/day) |

## Related

- Workflow rules derived from these failures → [../guides/agent-workflow-rules.md](../guides/agent-workflow-rules.md)
