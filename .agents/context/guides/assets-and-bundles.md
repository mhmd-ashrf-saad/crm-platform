<!-- Context: guides/assets-and-bundles.md | Priority: high | Version: 1.1 | Updated: 2026-12-22 -->

# Assets and Generated Bundles

Editing a blade or front-end source changes nothing on screen until the Vite
bundles under `public/{build,admin/build,installer/build,webform/build,sijilna-ui/build}`
are rebuilt. They are generated output, never committed. Most of the "my
Tailwind class does nothing" reports on this checkout are that one sentence.

## Key points

- **Rebuild, do not patch the bundle.** Run `make assets` (or `npm ci && npm
  run build` in the package whose sources changed) after editing views, CSS or
  JS. Build output is gitignored; the production image builds it in its Node
  `assets` stage from the tracked lockfiles, and CI verifies the manifests and
  that no build output is tracked.
- **A class generates only if a scanned file uses it.** Each
  `tailwind.config.js` `content` list is the whole discovery surface. Brand
  views sat outside every glob until
  `./../../Sijilna/Brand/resources/views/**/*.blade.php` was added to both, so a
  `packages/Sijilna/Brand/` override could not introduce a utility that no core
  view already used.
- **A failed build empties the output directory.** Vite runs with
  `emptyOutDir: true`, and there is no committed copy to restore from; fix the
  error and rebuild with `make assets`.
- **Determinism comes from the lockfiles.** Every package tracks its
  `package-lock.json`; build with `npm ci`, never `npm install`.
- **Design tokens are generated too.** The `--sijilna-*` tokens, their `token-groups.php`
  reference list, the Admin/WebForm/Installer palette maps and the palette table in
  [palette-token-map.md](palette-token-map.md) come from
  `packages/Sijilna/Brand/tokens/sijilna-tokens.json` via `make tokens`; CI runs
  `make tokens-check`. Never hand-edit the generated token stylesheet or the marked blocks.
- **Verify by selector presence, not by diffing.** A bundle can change
  wholesale. Assert the class you needed is in the emitted CSS, that
  `manifest.json` names a CSS artifact that exists, and that the page still
  answers 200 with no `.hot` file in `public/`.

## Related

- The build config that must stay upstream → [rebrand-boundary.md](rebrand-boundary.md)
- Serving and packaging → [../operations/environment-and-deployment.md](../operations/environment-and-deployment.md)
