<!-- Context: guides/assets-and-bundles.md | Priority: high | Version: 1.0 | Updated: 2026-12-03 -->

# Assets and Committed Bundles

Editing a blade changes nothing on screen. What serves the admin and the
installer is the **committed** bundle under `public/{admin,installer}/build`,
which only a rebuild rewrites. Most of the "my Tailwind class does nothing"
reports on this checkout are that one sentence.

## Key points

- **Rebuild, do not patch the bundle.** `npm run build` (Vite) in
  `packages/Webkul/Admin` or `packages/Webkul/Installer`, and commit the build
  output in the same commit as the blade change, or the screen and the tree
  disagree.
- **A class generates only if a scanned file uses it.** Each
  `tailwind.config.js` `content` list is the whole discovery surface. Brand
  views sat outside every glob until
  `./../../Sijilna/Brand/resources/views/**/*.blade.php` was added to both, so a
  `packages/Sijilna/Brand/` override could not introduce a utility that no core
  view already used.
- **A failed build deletes a tracked bundle.** Vite runs with
  `emptyOutDir: true`, so it empties the output directory before it compiles.
  Copy both build directories aside and record their checksums first; restoring
  `public/admin/build` from the last commit is the only recovery.
- **Determinism comes from the lockfiles.** Both packages track
  `package-lock.json`; build with `npm ci`, never `npm install`. The Installer
  had no lockfile in its history until one was committed, so its first pinned
  resolution is the baseline rather than a diff against `HEAD`.
- **Verify by selector presence, not by diffing.** A bundle can change
  wholesale. Assert the class you needed is in the emitted CSS, that
  `manifest.json` names a CSS artifact that exists, and that the page still
  answers 200 with no `.hot` file in `public/`.

## Related

- The build config that must stay upstream → [rebrand-boundary.md](rebrand-boundary.md)
- Serving and packaging → [../operations/environment-and-deployment.md](../operations/environment-and-deployment.md)
