# Self-hosted web fonts

`fonts.css` is linked by the admin layout, the anonymous (login) layout, the
public web form and the installer. Nothing on any page fetches a font from a
third-party host; `tests/Unit/BladeSubresourceIntegrityTest.php` enforces that.

Every file is a woff2 file Google Fonts served for the request noted below,
recorded on 2026-12-04 with a Chrome 120 user agent (a modern UA is what makes
`fonts.googleapis.com/css2` answer woff2 rather than ttf). Weights and subsets
are the ones this application asks for; `unicode-range` in `fonts.css` is copied
from Google's own response so a browser downloads only the subsets a page's
characters need.

| File | Bytes | Source |
| --- | --- | --- |
| `inter/inter-100-900-latin.woff2` | 48256 | `css2?family=Inter:wght@100..900` |
| `inter/inter-100-900-latin-ext.woff2` | 85068 | same |
| `inter/inter-100-900-vietnamese.woff2` | 10252 | same |
| `poppins/poppins-{400,500,600,700,800}-latin.woff2` | 7884, 7748, 8000, 7816, 7824 | `css2?family=Poppins:wght@400;500;600;700;800` |
| `poppins/poppins-{400,500,600,700,800}-latin-ext.woff2` | 5644, 5484, 5524, 5432, 5492 | same |
| `dm-serif-display/dm-serif-display-400-latin.woff2` | 24744 | `css2?family=DM+Serif+Display` |
| `dm-serif-display/dm-serif-display-400-latin-ext.woff2` | 10804 | same |

Inter is variable: one file per subset covers the whole 100–900 range the admin
layout requests, which is why there is no per-weight Inter file.

None of the three families ships Arabic glyphs, so Persian and Arabic copy was
already falling through to the platform stack before this change and still does;
no Arabic subset was invented here. Cyrillic, Greek and Devanagari are omitted
because no surface requests those scripts.

Licences, unchanged and committed alongside the fonts:

- `inter/OFL.txt` — SIL OFL 1.1, Copyright 2020 The Inter Project Authors
  (`github.com/google/fonts/ofl/inter`).
- `poppins/OFL.txt` — SIL OFL 1.1, Indian Type Foundry
  (`github.com/google/fonts/ofl/poppins`).
- `dm-serif-display/OFL.txt` — SIL OFL 1.1, Copyright 2014-2018 Adobe with
  Google LLC 2019 (`github.com/google/fonts/ofl/dmserifdisplay`).

Rebuild recipe: the table's bytes come from `css2` responses, so re-fetch the
stylesheet, keep the `latin`/`latin-ext`/`vietnamese` blocks, and download each
`fonts.gstatic.com` woff2 URL into the matching directory.
