<!-- Context: errors/nginx-caches-upstream-ip.md | Priority: high | Version: 1.0 | Updated: 2026-12-01 -->

# nginx proxies to a recreated container's dead IP

## Symptom

After `docker compose up -d --force-recreate app` (or `worker`), `/admin/login`
and `/up` return **502** while everything looks healthy: php-fpm inside `app` is
up, and `getent hosts app` inside `web` already resolves the new IP.

Measured 2026-12-01: 502 from 16:14:46 until 16:17:02, **2m16s**, ended by a
manual reload. Uptime Kuma recorded two failed heartbeats, and `maxretries = 2`
absorbed them without alerting — a 502 that lasts under three polls is invisible
to monitoring here.

## Cause

`deploy/docker/nginx.conf` has `fastcgi_pass app:9000;` with no `resolver`, so
nginx resolves the name **once, at config load**, and keeps that address for the
life of the master process. A recreated container gets a new IP on the compose
network; nginx keeps proxying to the old one, which no longer exists. A
graceful `nginx -s reload` re-resolves. Nothing in the app is broken, which is
why container health and `getent` both pass.

## Check

nginx logs the address it actually tried, so compare that with the live one:

```bash
docker compose -f deploy/docker-compose.yml logs --tail=40 web | grep upstream
docker inspect -f '{{range .NetworkSettings.Networks}}{{.IPAddress}}{{end}}' \
  sijilna-app
```

A different `upstream: fastcgi://<ip>:9000` in the log is this failure. php-fpm
answering inside `app` and `getent hosts app` in `web` returning the new IP only
confirm the app is fine — they say nothing about what the nginx master caches.

## Fix

```bash
docker compose -f deploy/docker-compose.yml exec -T web nginx -s reload
```

`deploy/deploy.sh` is being changed (`crm-2gz`) to reload nginx after it
recreates a container, because otherwise a deploy fails **its own** health gate
on `/admin/login` and rolls back for a reason that is entirely nginx's cache.

## Related

- Containers, ports and the compose file → [../operations/deployment-homelab.md](../operations/deployment-homelab.md)
- Deploy health gate and rollback → `deploy/README.md`
