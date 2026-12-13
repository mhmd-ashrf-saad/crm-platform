<!-- Context: operations/deployment-homelab-runtime.md | Priority: high | Version: 1.0 | Updated: 2026-12-04 -->

# Homelab runtime limits and failures

The resource ceilings the homelab deployment runs inside, and the runtime failures
it has actually produced. Where it runs, what the containers are, the ingress and
the health gate are in [deployment-homelab.md](deployment-homelab.md).

## Memory budget

Three containers measured at roughly **470 MB RSS** together, leaving about
**1.9 GB available** on the 4 GB host. The ceilings that hold it: MySQL
`--innodb-buffer-pool-size=128M --innodb-log-buffer-size=16M
--max-connections=60` (~350–400 MB), PHP-FPM `pm.max_children = 4` ×
`memory_limit = 256M` (1 GB worst case, 60–100 MB typical), nginx a few MB,
OPcache 128 MB shared once, and one more PHP process for the `worker`. If the box
swaps, lower `pm.max_children` to 3 before touching the buffer pool.

## First-boot failure that actually happened

The app container **restart-looped** with
`file(/var/www/html/.env): Failed to open stream: Permission denied`: the
installer's `getEnvAtRuntime()` reads `.env` with PHP's `file()`, and the file was
`600` owned by the host user, not uid 33. Laravel booted fine regardless
(`env_file` injects the same keys), so a healthy DB beside a restart-looping app
is this bug, not a database problem, and the read-only mount means the entrypoint
cannot repair it. Fix, host-side and once: `mohamed:www-data 640`, what runs
today (2026-11-30, after drifting to `1000:1000`); `600` uid 33 stays accepted
on this instance (D34), a new one being `640` deploy-user:33 — never `644`, the
file holds `APP_KEY` and the database passwords.

## PDF export failing under the Arabic locale

`APP_LOCALE=ar` and a quote PDF 500'd with `mkdir(): Permission denied` at
`/var/www/html/vendor/mpdf/mpdf/src/Cache.php:47`: `PDFHandler::downloadPDF()`
routes `ar` and `he` to mPDF (English goes to dompdf), whose `tempDir` is
`vendor/mpdf/mpdf/tmp`, built `root:root 0755` by `composer install` while PHP-FPM
runs as uid 33. The image now creates and chowns it; a `docker exec` chown proves
the diagnosis but dies at the next recreate, so only a rebuild holds.

## Related

- Deployment, containers, ingress, boot sequence and the health gate → [deployment-homelab.md](deployment-homelab.md)
- A failure that has its own file → [../errors/navigation.md](../errors/navigation.md)
