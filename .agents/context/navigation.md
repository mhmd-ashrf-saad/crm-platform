<!-- Context: navigation.md | Priority: critical | Version: 1.6 | Updated: 2026-12-20 -->

# Context Navigation

This is the project knowledge base for the crm-platform Sijilna product. Read
`.agents/context/quick-start.md` first, then the 1–3 category files your task
touches. The category list below is the whole map; nothing outside it is
authoritative.

## Categories

| Category | Purpose | Files |
| -------- | ------- | ----- |
| [operations/](operations/navigation.md) | How this checkout is provisioned, served, stored, reset and branded; where the live homelab demo runs | environment-and-deployment, deployment-homelab, deployment-homelab-runtime, provisioning, database, demo-dataset, brand, app-timezone |
| [guides/](guides/navigation.md) | Rules an agent must follow while working here | testing, agent-workflow-rules, codegraph-index, rebrand-boundary, palette-token-map, white-label-palette, design-token-guard, arabic-terminology, arabic-naming-inventory, datagrid-column-seam, datagrid-label-search, assets-and-bundles, import-ledger |
| [errors/](errors/navigation.md) | Failures that actually happened here, and how to detect each | lands-from-experience, installer-ignores-env-override, shared-evidence-directory-deleted, artisan-as-root-breaks-storage, observability-alert-traps, nginx-caches-upstream-ip, brevo-smtp-unauthorized-ip, dashboard-kpi-percentages |

## Entry points

- [quick-start.md](quick-start.md) — 60-second orientation for a fresh session.
- `scripts/README.md` — the full operational runbook (canonical detail).
- `deploy/README.md` — the homelab deployment runbook (containers, tunnel, verification).
- `Makefile` — the only sanctioned command surface; `make` with no arguments lists it.
- `AGENTS.md` — upstream conventions plus the fork-specific project section.

## Rules for this knowledge base

- Files are MVI: one topic, under 200 lines, 3–5 key points.
- Reference files and commands; do not restate their content.
- When the running system disagrees with a file here, fix the file and note it.
- Run `context-validate` after any change to this tree.
