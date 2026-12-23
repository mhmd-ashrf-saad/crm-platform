# Documentation index

Where each document set lives and who it is for. Only the folders below are
tracked in Git; `/docs/*` is gitignored otherwise.

| Folder | What is in it | Audience |
| --- | --- | --- |
| [`client-guide/`](client-guide/README.md) | The Arabic user manual in 17 illustrated chapters (with its screenshots in `client-guide/ar/assets/`), the internal facts and convention notes it is written from, and the English guide files | Clients, once they run the system; `client-guide/_internal/` is the team's source of truth for product claims |
| [`sales/`](sales/README.md) | The sales kit: `client-pack/` (six final send-ready PDFs), `client-sheets/` (client-facing Markdown sources), `html/` (printable sheets), `docx/` (editable Word files), `assets/` (screenshots), `internal/` (pricing as the single source of truth, scripts, playbook, target list). Start with its README | Mixed, split by folder: the buyer or partner receives `client-pack/` only; `internal/` never leaves the team |
| [`legal/`](legal/README.md) | The compliance pack: data-residency statement, privacy notice, data processing agreement and terms of service. No price ever appears here — `sales/internal/pricing.md` is the single source | Clients, at or before signature; contracts carry the numbers in a signed order form |
| [`ops/`](ops/README.md) | Runbooks and reviews: support SLA, incident response, security review, secrets handling, email deliverability, the decisions-to-confirm checklist, CI workflows, demo dataset, public demo, roles and permissions, upgrades, client onboarding | Internal; `support-sla.md` is the one file shareable with a client once its decisions are filled in |
| [`integrations/`](integrations/) | Integration notes: `whatsapp.md` (Meta-direct transport, env vars, webhook setup, procurement checklist), `lead-capture.md` and `api.md` (personal access tokens and authenticated API) | Internal; operator procedure for a client instance |
| [`design/`](design/) | The design system, rebrand palette directions, reference research, the Twenty clone blueprint and the hook/print exception lists | Internal; engineers and designers working on the admin UI |
| [`qa/`](qa/) | Test-scenario records: the keyboard and accessibility audit and the wave 1 / wave 2 scenario sheets | Internal; whoever runs a QA pass |

## Where the truth lives

- **Product facts and limits:** [`client-guide/_internal/facts.md`](client-guide/_internal/facts.md) and
  [`client-guide/ar/16-limits-and-provider.md`](client-guide/ar/16-limits-and-provider.md). Every
  sales and marketing claim must trace back to these.
- **Prices and packaging:** [`sales/internal/pricing.md`](sales/internal/pricing.md) only.
- **Arabic terminology:** [`.agents/context/guides/arabic-terminology.md`](../.agents/context/guides/arabic-terminology.md),
  enforced over the locale files and the documentation by `scripts/check-arabic-glossary.php`.
- **Open owner decisions:** [`ops/decisions-to-confirm.md`](ops/decisions-to-confirm.md).

`docs/roadmap.html` is a local working file that Git ignores; it is not part of
the tracked index.

## Checks

- `php scripts/check-arabic-glossary.php --docs` — the Arabic terminology rules over the Markdown surfaces.
- `./vendor/bin/pest tests/Unit/SalesDocxTerminologyTest.php tests/Feature/DesignTokenGuardTest.php` —
  the delivered sales `.docx` files and the sales print stylesheet.
