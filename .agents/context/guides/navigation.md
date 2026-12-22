<!-- Context: guides/navigation.md | Priority: high | Version: 1.6 | Updated: 2026-12-21 -->

# Guides

Rules an agent must follow while working in this checkout.

## Files

| File | Topic |
| ---- | ----- |
| [testing.md](testing.md) | Pest 3 suite, the `sijilna_test` database, the double-env pin trap, the tracked cache file, the e2e suite's empty-CI-install rule, the visual gates (component artifact gate vs operator whole-page harness), and the e2e locator rule (never match a row action by its utility classes) |
| [datagrid-column-seam.md](datagrid-column-seam.md) | How a record becomes a cell: one resolver for screen and file, `export_closure` wherever a closure emits markup or an array, the string-typed value binder, money cells |
| [datagrid-label-search.md](datagrid-label-search.md) | The toolbar search matching the label a cell shows: the derived label→identifier map, its `[]` opt-out, and why the raw `LIKE` is never removed |
| [assets-and-bundles.md](assets-and-bundles.md) | Why editing a blade changes nothing: committed Vite bundles, Tailwind `content` globs, `emptyOutDir`, `npm ci` and the lockfiles |
| [import-ledger.md](import-ledger.md) | `import_ledger`'s single writer, ids resolved after the write, and the transaction that makes a ledger failure roll the entity back |
| [agent-workflow-rules.md](agent-workflow-rules.md) | Beads configuration, one-writer rule, hard rules, how to prove work |
| [codegraph-index.md](codegraph-index.md) | The codegraph index: where it lives, the pinned sync command, and the surfaces it cannot answer for |
| [rebrand-boundary.md](rebrand-boundary.md) | Where the rebrand stops: internals stay upstream, in-scope surfaces, MIT and trademark limits |
| [arabic-terminology.md](arabic-terminology.md) | The one Arabic glossary: operator decisions, the 26-row approved review table, register and numeral rules, seeded-data Arabic, resolved and open questions |
| [palette-token-map.md](palette-token-map.md) | Every literal Tailwind palette family in the admin views and the design token it resolves to, with the exception list, the arithmetic and the measured contrast consequences |
| [white-label-palette.md](white-label-palette.md) | Per-client primary palette override: OKLCH derivation from `SIJILNA_BRAND_PRIMARY_COLOR`, appended stylesheet, contrast gate and refusals |
| [e2e-test-hooks.md](e2e-test-hooks.md) | The Playwright `data-testid` contract: naming, the Ui kit and composite hooks, the selector lint rules, the keyed allowlist and how to migrate a spec |
| [design-token-guard.md](design-token-guard.md) | The hardcoded-colour guard: five patterns, the ceiling baseline and its per-file exception table, how to react when it fires, how to justify a new exception, the regeneration command |
| [arabic-naming-inventory.md](arabic-naming-inventory.md) | Every Arabic name the product ships for one concept: 2,204-key corpus, 55 concepts and their conflict classes, suspect literals, homographs, Latin-only strings, client-guide audit, synonym map, machine-readable appendix |

## Related

- Test database provisioning → [../operations/database.md](../operations/database.md)
- The application timezone a test's "today" must be derived from → [../operations/app-timezone.md](../operations/app-timezone.md)
- Past failures → [../errors/lands-from-experience.md](../errors/lands-from-experience.md)
