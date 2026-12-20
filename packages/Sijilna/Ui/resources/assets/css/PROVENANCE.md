# twenty-tokens.css provenance

- Source: Twenty CRM `packages/twenty-ui` generated theme tokens
  (`scripts/generateThemeTokens.ts`), captured in `/var/tmp/pi-scratch/twenty-light.css`
  and `/var/tmp/pi-scratch/twenty-dark.css`, and copied via the prototype branch
  `proto/twenty-datagrid` at `7e7b7591a`
  (`packages/Sijilna/Ui/resources/assets/css/twenty-tokens.css`).
- Source URL: https://github.com/twentyhq/twenty (packages/twenty-ui design tokens).
- The only mechanical edit: the two `@layer twenty-ui { … }` wrappers are unwrapped
  (the declarations inside are untouched), so the token custom properties land in
  the single unlayered cascade described in docs/design/twenty-clone-blueprint.md §B.3.
- The prototype's appended Arabic rules and page-header chrome were removed from this
  file; Arabic restatements live in `sijilna-arabic.css`.
- Everything else (`--t-*` names, `color(display-p3 …)` values, the
  `@supports (corner-shape: squircle)` doubling block) is verbatim Twenty.

Mechanical unwrap: every `@layer twenty-ui {` line and its matching closing brace
was deleted; the enclosed blocks and declarations are byte-identical.
