# Print and PDF chrome: geometry-clone waiver

Blueprint §E.2 lets the quote PDF and the dashboard PDF keep their measured
geometry and take **ink and type only** from the brand palette. This file records
that waiver and what was actually changed on Slice 9.

## Why geometry stays

Both documents are rendered by mPDF (Arabic) or dompdf (English) from fixed
millimetre widths that the render tests pin:

- `tests/Feature/Quotes/QuotePdfRenderTest.php` and `QuotePdfTextLayerTest.php`
  assert that every line-item column declares a width, the name column is the
  widest, the totals arithmetic is unchanged and the text layer carries no
  `amp;` artefacts.
- `tests/Feature/PdfExportTest.php` asserts the `ForcePdfContentType` middleware
  on both branches.

Neither renderer resolves `var(--t-*)`, `display-p3`, squircle radii or CSS
grid, so the kit tokens cannot be consumed here. This is the second recorded
exception to token consumption, alongside §E.5 (email).

## What changed

A colour pass only, on both `quotes/pdf.blade.php` and `dashboard/pdf.blade.php`:

| Role | Before (Tailwind slate) | After (brand ink) |
| --- | --- | --- |
| Body ink | `#091341` / `#1F2937` | `#12263A` |
| Heading ink | `#0F172A` / `#111827` | `#12263A` |
| Secondary text | `#6B7280` / `#374151` | `#5A6472` |
| Hairline / rule | `#E5E7EB` / `#F1F5F9` | `#D9D2C4` |
| Table head fill | `#F8FAFC` | `#FAF7F1` |

Font families, page size, margins, column widths, page breaks, totals markup and
`DashboardController::getLogoDataUri()` are untouched.

## Not done

No `t-*` class was introduced into either PDF, and no Blade component was
composed: a kit component would emit `var(--t-*)` custom properties the PDF
engines drop, which would silently lose colour in the delivered document.
