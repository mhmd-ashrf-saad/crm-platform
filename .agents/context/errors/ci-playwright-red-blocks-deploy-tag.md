<!-- Context: errors/ci-playwright-red-blocks-deploy-tag.md | Priority: high | Version: 1.0 | Updated: 2026-12-21 -->

# A red Playwright run blocks the deploy tag

## Symptom

`main` gets a new commit, nothing deploys, and the homelab
`/opt/sijilna/deployed-tag` stays on an older tag. There is no `deploy-<sha>`
tag for the commit, and no deploy job failed in a way anyone is told about.

## Cause

`Deploy Tag` (`.github/workflows/deploy-tag.yml`) is woken by all four
workflows and publishes `deploy-<short sha>` only when every check-run on the
commit is complete and in `success neutral skipped`. A red or still-pending
`Admin | Playwright Tests` run therefore produces no tag at all — the gate is
silent, and the homelab timer keeps pulling the previous tag.

Proven on 2026-12-21 after the Twenty-clone admin swap: 30 failing tests across
6 of 15 Playwright shards. Five failure classes:

- specs assuming demo data on the empty CI install (CI installs with
  `php artisan sijilna:install --skip-env-check --skip-admin-creation`);
- server-HTML/markup assertions broken by the rebuilt, JS-rendered islands;
- stale old-DOM or Tailwind utility-class locators that match zero nodes and
  only time out;
- locale key or untranslated-phrase parity drift (then in `lang.spec.ts`, now in
  `tests/Feature/Lang/LocaleParityTest.php`);
- assertions that do not wait for debounced XHR (e.g. `products/search`).

## Check

```bash
gh run list --branch main --limit 8          # any red Admin | Playwright Tests run?
gh run view <run-id> --log-failed            # the failing specs per shard
gh api repos/{owner}/{repo}/tags --jq '.[].name' | grep "deploy-${sha:0:7}"
```

`deploy-<sha7>` absent while `main` is pushed is the signature. The tag appears
only after a fully green run of all four workflows; the homelab timer then
deploys it within three minutes.

## Fix rule

Fix the spec, not the workflow: create the data the assertion needs
(`tests/e2e-pw/utils/seeding.ts` `AdminSeeder`), assert the rendered DOM after
hydration, use semantic selectors, and wait for the debounced XHR. Never weaken
or delete an assertion; a test-only change is enough when the product is
correct, and a real product bug gets its own bead. Prove on a fresh scratch
install, then on `main`.

## Related

- The e2e rules and the local CI-parity run → [../guides/testing.md](../guides/testing.md)
- How the tag reaches the homelab → [../operations/deployment-homelab.md](../operations/deployment-homelab.md)
