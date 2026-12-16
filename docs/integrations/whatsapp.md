# WhatsApp Business inbox — integration notes

> **Status:** inbound and outbound code shipped (`crm-2vi.1`, `crm-2vi.2`),
> settings status screen shipped (`crm-2vi.3` slices 3–4). A live exchange
> still needs the operator procurement in §5 — until then the channel is
> unconfigured and every WhatsApp path fails closed.
> **Applies to:** every Sijilna instance that wants WhatsApp conversations in
> the inbox beside email.
> **Companions:** [../ops/secrets-handling.md](../ops/secrets-handling.md) §1b
> (the four `WHATSAPP_*` secrets, custody and rotation),
> `packages/Webkul/WhatsApp/` (the implementation).

## 1. Provider decision

**Primary: Meta Cloud API, direct.** The client owns the Meta business
account, the app, the phone number and the permanent system-user token. Sends
go through the provider-agnostic `WhatsAppTransport` contract
(`packages/Webkul/WhatsApp/src/Contracts/WhatsAppTransport.php`) with the Meta
implementation bound in `WhatsAppServiceProvider`.

Rejected as primary:

- **BSP (business solution provider).** A hosted provider removes Meta-app
  setup, at a recurring per-number fee and with the provider between us and
  the client's business account. It is a fallback, not the default: choosing
  one later flips only the transport binding, because the webhook receiver,
  the message store and the inbox rows are provider-shaped already.
- **Self-hosted bridge** (an unofficial WhatsApp Web client). Rejected on
  stability and terms-of-service grounds: the session can be banned or broken
  by a client update at any time, and a CRM must not hang a customer record
  on it.

## 2. What the code does today

- **Inbound.** `POST whatsapp/webhook` verifies `X-Hub-Signature-256` (HMAC
  over the raw body with `WHATSAPP_APP_SECRET`, constant-time compare). No app
  secret → **503** (unconfigured, so Meta retries later rather than dropping
  the message); forged signature → **403** with rate-limited logging. The
  `GET` handshake answers Meta's `hub.verify_token` check the same way.
  Payloads for a `phone_number_id` other than the configured one are ignored.
- **Store.** Each inbound message becomes an `emails` row with
  `source=whatsapp` and the provider `wamid` as `message_id` (already unique,
  so Meta redeliveries dedup), plus a `whatsapp_messages` sidecar carrying
  `phone_number_id`, `wa_id`, status and timestamps. Delivery callbacks move
  the sidecar status monotonically (`sent` < `delivered` < `read`).
- **Linking.** The sender is attached to a contact only on an exact
  normalized-phone match against `persons.contact_numbers`. An ambiguous
  number (two contacts) stays unlinked for manual linking in the mail UI —
  a wrong automatic link is worse than none.
- **Outbound.** `OutboundReplyService` queues the `SendWhatsAppReply` job
  (tries = 1, so a lost response can never double-send). The job re-checks the
  actor's data scope, then sends a free-form text **only inside Meta's
  24-hour customer-service window**, anchored on the customer's last inbound
  message. Outside the window the send is refused locally — zero HTTP calls —
  and recorded as a `failed` sidecar row. Provider failures are recorded the
  same way; success records `sent` with the provider wamid.
- **Template rule.** Free-form replies are legal only inside the 24-hour
  window. Outside it, Meta requires an approved template message. Template
  sending is **not** implemented; do not promise it. Business-initiated
  outreach therefore waits on a later slice, however the customer first
  writes in.
- **Status screen.** Settings → Other Settings → WhatsApp shows, per
  `WHATSAPP_*` key, only whether a value is set — never the value — so the
  screen is safe to screenshot for support.

## 3. Configuration

Secrets live only in the instance `.env` (both templates ship them empty).
See [../ops/secrets-handling.md](../ops/secrets-handling.md) §1b for custody
and rotation.

| Variable | Gates | Needed for |
| --- | --- | --- |
| `WHATSAPP_APP_SECRET` | inbound | verifying webhook signatures |
| `WHATSAPP_VERIFY_TOKEN` | inbound | the `GET` registration handshake; any long random string you invent |
| `WHATSAPP_PHONE_NUMBER_ID` | outbound (and inbound filtering) | the Meta phone-number id this install serves |
| `WHATSAPP_ACCESS_TOKEN` | outbound | a permanent system-user token for the Meta app |

Optional, with defaults: `WHATSAPP_DEFAULT_COUNTRY_CODE` (`20`, Egypt) and
`WHATSAPP_GRAPH_API_VERSION` (`v22.0`).

## 4. Registering the webhook with Meta

1. In the Meta app: add the WhatsApp product, register the business phone
   number, and create a system user with a permanent access token (§5).
2. Callback URL: `https://<public-host>/whatsapp/webhook`. It must be public
   HTTPS — Meta will not call `localhost`, a bare IP over HTTP, or a host
   whose certificate does not validate.
3. Verify token: the `WHATSAPP_VERIFY_TOKEN` value. HTTP method `GET` for the
   handshake only; message delivery is `POST` to the same URL.
4. Subscribe the app to the `messages` webhook field for the WABA.
5. Send one test message to the number and confirm: the `emails` row with
   `source=whatsapp`, the sidecar row, and the contact link (or its correct
   absence) in the inbox.

**Tunnel hostname caveat.** The reference deployment reaches the internet
through a Cloudflare tunnel (`crm.mohamedlabs.com` in the deploy template).
Meta calls whatever hostname is registered, so if the tunnel hostname ever
changes — new tunnel, new DNS name, tunnel down — the callback silently stops
and inbound WhatsApp stops with it, with no error on either side. After any
tunnel or DNS change, re-register the callback URL in the Meta app and send a
test message before telling the client WhatsApp is broken or fixed.

## 5. Procurement checklist (operator, gates live proof)

Everything in this section needs the operator's own Meta business account,
payment method and public hostname. None of it can be done from the codebase.

1. Meta business account (or the client's, administered by the client).
2. Meta app with the WhatsApp product; a registered business phone number
   (a number already on WhatsApp Business elsewhere must be migrated or
   deleted there first — Meta allows one home for a number).
3. System user with a permanent access token scoped to the app; copy it into
   `.env` as `WHATSAPP_ACCESS_TOKEN`. Never commit it, never paste it into a
   ticket or chat.
4. Payment method on the Meta account — outbound conversation pricing is
   billed per conversation, so a live number without one will stop sending.
5. Public HTTPS callback (§4), reachable from Meta's servers.
6. One real two-way exchange (inbound message → inbox → reply → handset),
   saved as the acceptance transcript for `crm-2vi`.
7. The configuration notes below, completed with real numbers.

### Cost notes (fill at procurement time — do not guess here)

| Item | Value |
| --- | --- |
| Provider | Meta Cloud API, direct (chosen provider; a BSP would replace this line) |
| Pricing checked on | **to fill — date** |
| Egypt marketing conversation | **to fill — EGP per conversation, from Meta's pricing page that day** |
| Egypt utility conversation | **to fill** |
| Egypt authentication conversation | **to fill** |
| Egypt service conversation (inside the 24h window) | **to fill** |
| Currency conversion used | **to fill — Meta bills in USD; record the rate and date relied on** |
| Monthly fixed cost | USD 0 with Meta direct (no per-number fee); BSP alternatives quote one — record any quote relied on |

Per-message WhatsApp pricing changes and is published per country and
category; a number written here without its check date is a stale number.
Record the date, the category prices and the conversion rate actually seen,
then quote the client from that dated line — not from this file's memory.

## 6. Failure behaviour, briefly

| State | Behaviour |
| --- | --- |
| No app secret | webhook `503`; Meta retries; nothing is trusted or stored |
| Forged signature | `403`, rate-limited log line with the source address |
| No access token / phone number id | outbound job fails loudly, `failed` sidecar, nothing sent |
| Reply after the 24h window | refused locally, zero HTTP calls, `failed` sidecar |
| Provider rejects a send | `failed` sidecar with the outcome; the reply is not retried silently |
