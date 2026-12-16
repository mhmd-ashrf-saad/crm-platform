# Deploy live proofs (operator steps)

The deploy cluster merged as `9df08c1f` (plus `d7a98680`) was verified with
fixtures and locally, never live. This file is the credential-free half of
bead `crm-tgt`: it states exactly what an operator must still do on the real
GitHub remote and the homelab, what evidence proves each proof, and when the
bead may be closed. Nothing here claims any proof has run.

Credential-free readiness (any checkout, writes nothing except a report file
the caller names):

```bash
bash deploy/live-proofs.sh                  # mechanism checks; 3 live proofs SKIP
bash deploy/live-proofs.sh --require-live   # also fail while any live proof is outstanding
bash deploy/live-proofs.sh --report /path/to/report.txt
```

The script never pushes, tags, deploys, calls the network, or touches a
container. A `SKIP` is outstanding operator work, not a pass. The checks pin,
per bead: per-sha serialisation and by-name checker exclusion in
`.github/workflows/deploy-tag.yml` (`crm-zg9`, `crm-gp6`); the parsed
`nginx -T` digest gate and its rollback path in `deploy/deploy.sh`
(`crm-hlt`); `deploy/docker/nginx.conf` as a non-image glob in both
`deploy.sh` and `.dockerignore`, with `composer.*` staying an image input
(`crm-251`); and the nginx-only `/healthz` location plus the web healthcheck
(`crm-frj`).

## Proof 1 — simultaneous workflows tag exactly once, no rerun (`crm-zg9`, `crm-gp6`)

Operator steps:

1. Push a commit to `main` whose workflows finish together (an ordinary
   green commit is enough; do not engineer a failure). Pushing is the
   operator action — crew work never pushes.
2. Watch the `Deploy Tag` runs for that sha (`gh run list` or the Actions
   UI). Record: how many wakes ran, in what order, and the log lines showing
   siblings ignored or serialised.
3. Confirm exactly one `deploy-<short sha>` tag exists for the commit
   (`git ls-remote --tags origin 'deploy-*'` filtered to that sha) and that
   no `gh run rerun` was needed.
4. Alternative or addition for `crm-gp6`: take a commit that already carries
   a failed `Tag the commit as deployable` check-run, push nothing new, and
   re-run/reconcile it; it must tag successfully because its own earlier
   failed attempt no longer blocks it.

Proven when: one tag, no rerun, and the run log shows the sibling wakes
ignored (by-name exclusion) or serialised behind the per-sha concurrency
group. File the run URLs, the tag line, and the relevant log excerpt with the
bead.

## Proof 2 — parsed-config digest gate fails closed (`crm-hlt`)

Operator steps, on the homelab during a maintenance window (this drill
deliberately breaks the served config, so the rollback must be watched):

1. Note the currently deployed tag and confirm `web` is healthy
   (`make status` on the dev checkout is not this host's proof; use the
   homelab's own `docker ps` / compose state).
2. Make the running `web` container serve a config that differs from the
   checkout's tag — for example hand-edit the mounted file inside the
   container's namespace so the mounted copy no longer matches the tag's
   parsed `nginx -T` output. Do not edit the checkout itself.
3. Trigger a deploy of the current tag (the three-minute
   `sijilna-deploy.timer` tick, or the operator's normal deploy path).
4. Record the three required effects in the deploy log/journal:
   `webconf: GATE FAILED - parsed config digest mismatch`, the rollback to
   the previous tag, and the single Telegram alert. A health-gate-only
   pass with no gate failure is a failed proof, not a pass.
5. Confirm the site is serving the previous (good) tag afterwards and the
   alert arrived exactly once for that reason.

Proven when: mismatch logged, rollback completed, alert sent, previous tag
serving. File the log excerpt (with digests), the rollback lines, and the
alert line with the bead. `deploy.sh`'s honest limit still applies: the
parsed half is sound only because `ensure_web_conf_current()` recreates
`web` onto the current inode first — this drill must therefore diverge the
parsed output, not merely the mounted inode.

## Proof 3 — nginx-only tag: build skipped, `/healthz` answers alone (`crm-frj`, `crm-251`)

Operator steps:

1. Prepare a tag whose only change is `deploy/docker/nginx.conf` (for
   example one new response header), and push it through the normal
   tag-and-deploy path. This is the same operator push as proof 1's world;
   it may be the same session, as a separate later tag.
2. In the deploy log, confirm the build was skipped: `build: skipped, no image inputs changed`
   and no `composer install` output. A rebuild here
   fails the proof even if the site ends up correct.
3. Confirm `web` shows healthy in `docker ps` and that the new header is
   visible on the externally reachable URL (`curl -I https://<hostname>/`).
4. Prove `/healthz` is nginx-only: with the `app` container stopped, run
   `docker exec <web> wget -qO- http://127.0.0.1/healthz` inside the web
   container and record the `200`/`ok` result, then start `app` again and
   confirm the site is whole. Stopping `app` is a brief, deliberate outage
   of PHP pages only; do it in the same maintenance window as proof 2 if
   possible, and restart `app` immediately after capturing the output.

Proven when: build-skipped log line, healthy `web`, `200 ok` from
`/healthz` with `app` stopped, and the new header visible externally. File
all four captures with the bead.

## Closing `crm-tgt`

Close the bead only when all three proofs above have run live and their
evidence is filed on the bead. The credential-free readiness check passing
proves the mechanisms are present in the checkout; it is not evidence that
any live proof ran, and a run of `deploy/live-proofs.sh`
must never be recorded as closing the bead.
