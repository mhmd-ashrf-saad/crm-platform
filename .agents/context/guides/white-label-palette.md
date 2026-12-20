<!-- Context: guides/white-label-palette.md | Priority: high | Version: 1.0 | Updated: 2026-12-20 -->

# Per-client palette override

One primary colour in a client instance's configuration drives the full primary
token ramp, appended after the shipped Direction A stylesheet. The mechanism
lives in `packages/Sijilna/Brand/src/PrimaryScale.php` and is wired by
`app/Providers/BrandingServiceProvider.php`.

## Key points

- **Configuration surface:** `SIJILNA_BRAND_PRIMARY_COLOR` in the instance's
  `.env`, read through `config/sijilna.php` as the raw `sijilna.primary_color`
  and resolved at boot into `sijilna.brand_color` / `sijilna.brand_color_custom`.
  An unset value keeps the house palette with no warning.
- **Derivation:** `PrimaryScale::deriveSteps()` converts the anchor to OKLCH,
  pins it at `primary-900`, and builds the other steps from the recorded
  Direction A lightness ladder and chroma profile at the anchor's hue. Each
  step is gamut-mapped into sRGB by chroma reduction (40-step bisection), then
  emitted as hex plus space-separated `--sijilna-primary-<step>-rgb` channels.
- **Served output:** `PrimaryScale::stylesheet()` emits the derived ramp,
  `--sijilna-action-bg` / `--sijilna-header-bar`, the light aliases and the
  `.dark` alias block. `BrandingServiceProvider::registerTokenStylesheet()`
  appends that block after `packages/Sijilna/Brand/resources/assets/css/sijilna-tokens.css`
  on the `sijilna.tokens` route. The default house install still returns a
  `BinaryFileResponse` for the stylesheet file unchanged.
- **Request-time, not build-time:** the override is computed per request during
  provider boot and route rendering. The trade-off is a small OKLCH compute on
  each request with no per-client build artifact; the version query
  `?v=<mtime>-<hash>` changes when either the shipped file or the derived
  override changes.
- **Contrast gate:** an anchor must reach 4.5:1 against `#FAF7F1` paper. The
  derived steps are then checked as a whole and refused together when any pair
  fails: the derived light/dark text, link, chip, row, tag, action and header
  pairs at 4.5:1, plus the dark secondary border at 3:1. A refusal keeps the complete house palette, logs a warning and
  omits the override panel.
  - `#B07D2B` is refused at the anchor gate: 3.38:1 on paper, below 4.5:1.
  - `#8A5A1A` passes the anchor check but its derived `primary-700` link on
    paper measures 3.68:1, so the whole derivation is refused.
- **Overridable:** the primary ramp (50-950) plus action, action hover,
  secondary action text/border, link, link hover, focus ring, row hover,
  row selected, header bar/border and the cyan, turquoise, sky and blue tag
  pairs in light and dark.
- **Not overridable:** neutral scales, semantic success/warning/danger/info
  colours, radii, typography, density, elevation, spacing, motion and the
  logo/wordmark assets. Those stay pinned to the Direction A system.
- **Why config/env, not `core_config`:** the override is an instance-level
  deployment choice that must be resolved before the provider boots and before
  any database read; a stored `core_config` row would also be editable in the
  admin without a rebuild but would fail closed differently and could drift
  from the config the layouts read. `php artisan sijilna:brand` continues to
  seed the brand colour row only; the palette derivation reads `config()`.
- **Reference page:** `sijilna.tokens.reference` receives `clientPalette` from
  `BrandingServiceProvider::clientPrimaryScale()` and renders a
  "Per-client palette override" panel with the anchor and derived steps when
  valid. An unconfigured or refused palette renders no panel.

## Verification

```bash
./vendor/bin/pint --test
php artisan test --filter=WhiteLabelPaletteTest
```

Expected: Pint exits 0; the palette test file covers exact Direction A steps,
the `#7A1F1F` derivation and appended stylesheet, the `#B07D2B` anchor refusal,
the `#8A5A1A` derived-role refusal, the default binary stylesheet, the default
reference page, the override route/page, the unsafe fallback and the boot-time
config wiring (valid anchor sets `brand_color` and a hashed `tokens_version`;
unsafe anchor keeps the house colour and the plain mtime version).

## Related

- Brand identity rules and the config layer → [../operations/brand.md](../operations/brand.md)
- Tailwind palette family map and exceptions → [palette-token-map.md](palette-token-map.md)
- Direction A derivation method and OKLCH source table → [../../../docs/design/rebrand-palette-directions.md](../../../docs/design/rebrand-palette-directions.md) §2 and §10
