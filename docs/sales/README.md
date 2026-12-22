# Sales — internal working documents

Status: **internal folder, mixed contents**. Every file here is one of two
things, and the table below says which:

- **Client-facing** — written to be shown, printed or forwarded to a buyer, a
  partner or a referrer. It says nothing this folder would not say out loud.
- **Internal** — never leaves the team. Speaking aids, prices we quote from, the
  reasoning behind a number.

Until now the only client-facing file was [`offer-sheet-ar.md`](offer-sheet-ar.md).
That is no longer true: partner-facing sheets and the HTML offer pages sit beside
it, so a file is client-facing only if its row says so — and a new file is marked
in this table on the day it is added, not later.

## What is in this folder

| File | What it is | Who reads it |
| --- | --- | --- |
| [`pricing.md`](pricing.md) | Single source of truth for packaging and money: the model, the three tiers, add-ons, founding terms, the referral programme (§10), and the market anchors each number is defended with | Anyone who quotes a price |
| [`partner-meeting-kit.md`](partner-meeting-kit.md) | **Internal.** The entry point to this folder: the reading order by time you have (ten minutes, an hour, longer), the tab order for the screen share, what to print or export, the two sheets to send afterwards, the files that never leave the team, and the three claims forbidden in the call. A map of the pack, not a third copy of the price sheet | The owner alone, before the partner call — never shown on screen and never forwarded |
| [`offer-sheet-ar.md`](offer-sheet-ar.md) | **Client-facing.** The one-page offer sheet, in Arabic, print-ready | The buyer |
| [`proposal-ar.md`](proposal-ar.md) | **Client-facing.** The technical and financial proposal sent with the scope annex: what the buyer needs, the proposed solution, the work schedule, the price table and the payment terms | The buyer |
| [`scope-of-work-ar.md`](scope-of-work-ar.md) | **Client-facing.** The binding scope-of-work annex signed with the contract: what is delivered, what the client commits, the acceptance tests and what sits outside the scope | The buyer, at signature |
| [`sales-playbook-ar.md`](sales-playbook-ar.md) | **Internal.** The owner-only playbook the `.docx` of the same name prints: the numbers by heart, the three diagnostic questions, the 90-second demo path, six objections, the red lines and the pre-meeting checklist — written in Egyptian colloquial because it is a memorising aid, not a client sheet | The owner alone — never handed to a client |
| [`partner-program-ar.md`](partner-program-ar.md) | **Client-facing.** One A4 page, Arabic: the referral sheet a partner is shown, with what he earns, when it is paid, how a referral is registered, and a signature line. Not a legal contract. Every number cited from `pricing.md` §10 | The partner or referrer |
| [`real-estate-offer-ar.md`](real-estate-offer-ar.md) | **Client-facing.** One A4 page, Arabic: the offer sheet rewritten for a property office a partner introduces, with no feature the product does not have | The referred property office |
| [`demo-invite-ar.md`](demo-invite-ar.md) | **Client-facing.** The short Arabic demo invitation: what Sijilna is, the demo link (`crm.mohamedlabs.com/admin/login`) with credentials in the accompanying message, a compact tour with three current Arabic screenshots from `assets/`, and the honest limits | The prospect before the demo call |
| [`assets/`](assets/) | **Client-facing.** Three current Arabic screenshots of the live demo captured from the Twenty-style admin at 1400 × 900 WebP: `demo-dashboard-ar.webp`, `demo-kanban-ar.webp`, `demo-lead-record-ar.webp` | The demo invite (Markdown source and printable HTML) |
| [`html/`](html/) | **Client-facing.** The partner, real-estate and demo-invite sheets rendered as printable HTML (`partner-program-ar.html`, `real-estate-offer-ar.html`, `demo-invite-ar.html`) with a shared `print.css`; the Markdown file is the source, the HTML is what gets printed or sent | Whoever prints or forwards a sheet |
| [`pdf/`](pdf/) | **Client-facing.** The partner, real-estate and demo-invite sheets as ready-to-send PDFs (`partner-program-ar.pdf`, `real-estate-offer-ar.pdf`, `demo-invite-ar.pdf`) rendered from `html/`; these are the files forwarded on WhatsApp. The HTML stays the source of truth — a PDF that shows anything the HTML does not is stale and gets re-rendered | Whoever forwards a sheet on WhatsApp |
| [`docx/`](docx/) | **Internal.** The four older buyer sheets (`offer-sheet-ar.docx`, `proposal-ar.docx`, `sales-playbook-ar.docx`, `scope-of-work-ar.docx`). The printable versions of the partner, real-estate and demo-invite sheets are the `html/` files, not these. Each sheet's Markdown file above is its text source and is covered by `scripts/check-arabic-glossary.php`; the `.docx` carries the designed right-to-left layout and header logo, so a terminology correction lands in the delivered file's `word/document.xml` itself rather than by re-exporting through a generic converter, which drops that layout. `tests/Unit/SalesDocxTerminologyTest.php` pins the delivered files to the approved vocabulary in `.agents/context/guides/arabic-terminology.md` | Whoever needs a Word file to edit |
| [`client-pack/`](client-pack/) | **Client-facing.** The single folder sent to a prospect: the three buyer Word files (`offer-sheet-ar.docx`, `proposal-ar.docx`, `scope-of-work-ar.docx`) copied from `docx/`, plus the rendered `demo-invite-ar.pdf` | The prospect |
| [`target-list.md`](target-list.md) | The framework for building the 40-account target list: segments, columns, sourcing, lead scoring, weekly routine. A method, not a list of leads | Whoever builds the list |
| [`discovery-script-ar.md`](discovery-script-ar.md) | The 20-minute first-meeting script in Egyptian colloquial, with the demo path, the price presentation and six objections | Whoever runs the first meeting |
| [`demo-script.md`](demo-script.md) | Eleven-beat live demo (20-30 min): the URL, the click and the Arabic line for each beat, the three moments that land, what must not be shown, and an answer for every question it refuses to promise — every URL checked against `packages/Webkul/Admin/src/Routes/Admin/` | Whoever runs the demo |
| [`meeting-cheat-sheet.md`](meeting-cheat-sheet.md) | Internal, one page, Egyptian colloquial: the five numbers and five sentences to hold, four objections, three forbidden claims, the three outcomes the call must produce, and the pre-call server check with its exact commands and its written fallback | The owner, ten minutes before the partner call — never shown on screen |
| [`friend-meeting-script-ar.md`](friend-meeting-script-ar.md) | Internal, 45-minute timed script for an **online** call with a friend who is a partner, not a buyer: opening frame, three diagnostic questions, screen-share order, the money in the order that ends on his 15%, the ask for three named introductions, and five ready-to-paste WhatsApp messages | Whoever runs the partner conversation — internal, but the WhatsApp blocks are meant to be sent verbatim |

## Operating cadence

These are weekly and monthly quotas, not aspirations. They are the number the
pipeline is planned backwards from.

| Cadence | Quota |
| --- | --- |
| Weekly | **10 new first meetings** booked |
| Weekly | **5 discovery conversations** held (the 20-minute script) |
| Weekly | **2 demos** to a named decision maker with a real quote from their business on screen |
| Monthly | **1 written case study** produced |
| Per closed client | **3 named introductions** requested, by name, at signature or at handover — never "do you know anyone?" |

Three named introductions per closed client is the growth engine: it is the only
channel that produces warm accounts at zero cost, and it is written into the
founding-client terms for that reason. What an introduction is worth when it
converts is [§10 of `pricing.md`](pricing.md) — 15% of the licence collected,
paid once, with no effect on the client's price.

## Ground rules for anything written here

1. **No claim that is not traceable to `docs/client-guide/_internal/facts.md` or
   `README.md`.** If a feature is not in the digest, it does not go in a sales
   document.
2. **Sijilna is a sales register, not accounting software.** No e-invoicing, no
   tax authority integration, no invoices. There is no such code in this
   repository, so there is nothing to promise. See `pricing.md` §1.
3. **There are zero clients today.** No testimonial, no logo, no reference site
   and no "used by N companies" line exists, and none may be written. Documents
   in this folder are built to work with zero references; the reference section
   is filled after the first client signs.
4. **No contact detail is invented.** A phone number, an email address or a
   company name that nobody supplied stays a `<!-- TODO(المالك) -->` until the
   owner fills it.
5. **The Arabic manual is written in 17 chapters and illustrated with screenshots**
   from `docs/client-guide/ar/assets/`; video training does not exist.

## Where the truth lives

Numbers and packaging: `pricing.md` only. If a price changes, it changes there
first, then in `offer-sheet-ar.md`. Product limits: chapter 16 of the Arabic
manual (`docs/client-guide/ar/16-limits-and-provider.md`) is the honest list of
what the product does not do, and every sales document must agree with it.
