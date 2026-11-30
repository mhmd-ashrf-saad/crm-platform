<!-- Context: errors/artisan-as-root-breaks-storage.md | Priority: high | Version: 1.0 | Updated: 2026-11-30 -->

# Artisan run as root breaks artisan as uid 33

## Symptom

An artisan command that ran fine now fails when run as `www-data`:

```text
fopen(/var/www/html/storage/framework/cache/data/91/3f/913f6f…): Failed to open stream: Permission denied
```

The same command still succeeds as root, which is what makes it look like a
Laravel bug rather than an ownership one.

## Cause

`docker compose exec` enters the container as its default user — root — not as
the `www-data` uid 33 the entrypoint uses via `setpriv`. A root-run artisan
writes cache directories owned `0:0` into a tree owned by `33:33`, and uid 33
then cannot write beneath them.

Measured 2026-11-30 on the homelab instance: four root-owned directories under
`storage/framework/cache/data/`, created by a single `php artisan schedule:list`
call that omitted `setpriv`. Afterwards `schedule:list` failed as `www-data` and
succeeded as root.

## Check

```bash
sudo find /opt/sijilna/app/storage -user root | wc -l   # must be 0
```

Any non-zero count is this failure, whether or not a command has failed yet.

## Fix

```bash
sudo chown -R 33:33 /opt/sijilna/app/storage
```

The entrypoint's `chown -R` at the next container start would eventually do the
same, but a running container keeps serving with the broken tree until then.

## Prevention

Every artisan invocation on a container goes through `setpriv`, never bare:

```bash
docker compose -f deploy/docker-compose.yml exec -T app \
  setpriv --reuid=www-data --regid=www-data --clear-groups php artisan <cmd>
```

Two side effects worth knowing when running this way: `psysh` tries to write
`/root/.config/psysh` and refuses, so `artisan tinker` needs
`-e HOME=/tmp`, and any file the command writes lands owned by `33:33` where it
belongs.

## Related

- Boot sequence and the uid-33 invariant → [../operations/deployment-homelab.md](../operations/deployment-homelab.md)
- Rule in context → [../guides/agent-workflow-rules.md](../guides/agent-workflow-rules.md)
