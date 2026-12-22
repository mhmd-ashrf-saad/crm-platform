# Landing page — putting it live on the product domain

The marketing pages shipped for `crm-az6` are part of the application: the
landing page at `/`, the offer page at `/offer`, the contact page at
`/contact`, and screenshots of the real Arabic interface served from
`packages/Sijilna/Brand/resources/assets/marketing/`. This runbook is the
remaining operator work. Nothing here is done by the code change itself.

## What is already true in code

- `GET /` serves the landing page **only** where `SIJILNA_MARKETING_HOME=true`
  (`config/sijilna.php`). Everywhere else the root keeps redirecting to the
  admin login, so a client instance shows no marketing page at its root.
- `/offer` carries the decided prices and the honest limits. Prices are copied
  from `docs/sales/internal/pricing.md`, the single source of truth: change them there
  first, then here (`packages/Sijilna/Brand/resources/views/marketing/offer.blade.php`) and in
  `docs/sales/client-sheets/offer-sheet-ar.md`.
- `/contact` turns a submission into a lead on the default pipeline (first
  stage), after validation, a honeypot field and a 10/minute/IP throttle.
  There is no mail involved, so nothing can be used to send outbound mail.
- Public marketing pages carry no mention of the upstream project (operator
  decision 2026-12-19): the landing footer keeps only the Sijilna description
  and the auth screens keep the plain powered-by line. MIT attribution stays
  in `LICENSE` and `THIRD-PARTY-NOTICES.md` as a legal notice, not branding.
- The screenshots are captures of the real interface over the seeded demo data
  set, not stock imagery. They were recaptured on the rebuilt admin UI on
  2026-12-21 (`crm-az6.1`), so the copies under `docs/client-guide/ar/assets/`
  still carry the earlier `crm-52m` captures. When the interface changes
  visibly, re-capture per `docs/client-guide/_internal/screenshots.md`,
  refresh the copies in `packages/Sijilna/Brand/resources/assets/marketing/`,
  and extend `MarketingController::SCREENSHOTS` plus the captions in
  `packages/Sijilna/Brand/resources/views/marketing/index.blade.php` together.

  The blades live in the brand package, not in the app's `resources/views/`:
  that directory is gitignored (`*` in its `.gitignore`), so a view placed
  there could never be committed. `BrandingServiceProvider` registers a
  `marketing` view namespace for them.

## Operator steps to go live (not yet done)

1. **Stand up the product-domain instance** and point `sijilna.com` (DNS,
   registrar permitting — the domain was verified unregistered at brand
   approval time) at it, with TLS via the existing deploy stack.
2. **Set the flags in that instance's `.env`** (never commit the file):
   `SIJILNA_MARKETING_HOME=true`. Leave `SIJILNA_DEMO_URL` empty until the
   demo instance is reachable.
3. **Verify from outside the server**, not from localhost:
   `curl -s -o /dev/null -w '%{http_code}\n' https://sijilna.com/` → `200`;
   the page shows the Arabic landing page and the dashboard and kanban
   screenshots, with no upstream mention in the page. `https://sijilna.com/offer` and
   `/contact` answer `200`; staff still sign in at `/admin/login`.
4. **Submit a real enquiry** through `/contact` and confirm it appears as a
   lead on the default pipeline in the admin, then delete that test lead.
5. **Demo link last:** once `crm-6qf`'s operator steps are done (a second,
   seeded instance with scheduled reset and non-delivering mail, reachable
   at its hostname), set `SIJILNA_DEMO_URL=https://<demo hostname>` and
   confirm the landing page's demo call-to-action appears and answers.

## Known sharp edge

The screenshot route parameter is named `{shot}`, not `{file}`. Measured on
this stack, Laravel's `SubstituteBindings` middleware aborts a `{file}`
parameter with a 404 before the controller runs; the allowlist in
`MarketingController::SCREENSHOTS` is the route's only gate by design.
