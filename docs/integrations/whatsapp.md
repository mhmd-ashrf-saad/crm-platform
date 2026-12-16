# WhatsApp — integration and operator procurement

> **Status:** code shipped and fixture-proven (slices 1–3, beads `crm-2vi.1`,
> `crm-2vi.2`, `crm-2vi.3` slices 3–4). **Live operation is not yet proven:**
> no Meta business/app/number has been procured, so no real exchange exists.
> Slice 5 below is the operator-gated remainder and `crm-2vi` cannot close
> before it.
> **Companions:** [secrets-handling.md](../ops/secrets-handling.md) §1b (the
> keys this page names), `deploy/README.md` (the tunnel and the recreate step
> that makes an `.env` edit take effect).

## 1. Provider decision

**Primary: Meta Cloud API, direct.** The client owns the Meta business, the
app, the phone number and the permanent system-user token. Sends go through
the provider-agnostic `WhatsAppTransport` contract with a direct Meta
implementation (`MetaWhatsAppTransport`, hardcoded `graph.facebook.com`
host), so this choice costs no recurring per-number fee and no intermediary
holding the customer relationship.

Rejected as the primary:

- **Business solution provider (BSP)** — a recurring per-number fee and a
  second party in the message path. It stays a fallback: choosing one later
  flips only the transport binding behind the same contract; the inbox,
  storage and 24-hour-window logic do not change.
- **Self-hosted bridge** — unofficial-client terms risk and stability risk,
  for a channel whose whole value is customer trust.

What the shipped code does, before any procurement:

- **Inbound:** Meta POSTs to `whatsapp/webhook`, signature-verified with
  `WHATSAPP_APP_SECRET` (503 unconfigured, 403 forged); the GET handshake
  echoes `WHATSAPP_VERIFY_TOKEN`. Each message lands in the mail inbox
  beside the other channels, linked to a contact only on an exact
  normalized-phone match (an ambiguous number stays unlinked for manual
  linking in the mail UI).
- **Outbound:** a free-form reply is queued and sent only inside Meta's
  24-hour customer-service window anchored on the customer's last inbound
  message. Outside the window the send is refused locally — no template
  sending exists yet, so an expired window needs an approved template
  (a separate piece of work, not a silent retry).
- **Status:** configure, check, and rotate the keys below; the settings
  screen **Settings → WhatsApp** shows variable names and configured/not
  configured booleans only — never a secret value.

## 2. Environment variables

All secrets live in the instance `.env` only (placeholders in
`.env.example` and `deploy/.env.deploy.example`). After editing them,
recreate the `app` container (`deploy/README.md`) or nothing changes.

| Variable | Secret? | Used for |
| --- | --- | --- |
| `WHATSAPP_APP_SECRET` | Yes | Verifies `X-Hub-Signature-256` on inbound webhook POSTs |
| `WHATSAPP_VERIFY_TOKEN` | Yes (shared secret) | Echoed by the GET verification handshake; choose a long random value |
| `WHATSAPP_PHONE_NUMBER_ID` | No (identifier) | The WhatsApp Business phone number id this installation serves; payloads for any other id are ignored |
| `WHATSAPP_ACCESS_TOKEN` | Yes | The permanent system-user token for outbound sends. Never put a short-lived app token here: it expires and sends start failing silently |
| `WHATSAPP_DEFAULT_COUNTRY_CODE` | No | Prepended to national-format stored numbers (default `20`, Egypt) |
| `WHATSAPP_GRAPH_API_VERSION` | No | Meta Graph API version (default `v22.0`) |

Inbound needs the app secret and verify token. Outbound needs the access
token and the phone number id. Settings → WhatsApp derives exactly those two
states.

## 3. Webhook registration (at procurement time)

1. In the Meta app, add the **WhatsApp** product and register the number.
2. Set the callback URL to `https://<public-hostname>/whatsapp/webhook`
   (see §5 — it must be public HTTPS, and the hostname must not change).
3. Set the verify token (the value in `.env`) and complete Meta's
   verification handshake. A 503 here means the token is unset on the
   instance: fix `.env`, recreate `app`, retry.
4. Subscribe the app to the `messages` webhook field (message + status
   callbacks ride on it).
5. Confirm with a first real inbound message; it should appear in the mail
   inbox within seconds, linked when the sender's number exactly matches a
   contact.

## 4. Procurement checklist (slice 5 — operator)

Nothing here needs a developer; every step needs the operator's own Meta
business account, a payment method, or a phone. Record dated evidence
(transcript + provider/cost notes) against bead `crm-2vi` when done.

- [ ] Meta **business** account created/verified (business settings, legal
      identity and address — Meta reviews these).
- [ ] Meta **app** created with the WhatsApp product; app secret copied to
      the operator's password manager first, then into `.env`
      (`WHATSAPP_APP_SECRET`).
- [ ] A **phone number** registered for WhatsApp (a dedicated business
      number; a personal number given to Meta cannot be un-given).
      `WHATSAPP_PHONE_NUMBER_ID` set from the app's WhatsApp → API setup.
- [ ] **System user** created in Business Settings with a permanent token
      scoped to that app/`whatsapp_business_messaging`; the token goes to
      `WHATSAPP_ACCESS_TOKEN` via the password manager, never through chat.
- [ ] **Payment method** on the Meta business account (messages beyond the
      free tier are billed per conversation).
- [ ] Callback URL registered per §3 over the **public HTTPS** hostname,
      `messages` field subscribed, handshake + first inbound verified.
- [ ] One **real two-way exchange**: customer sends, reply inside 24h is
      delivered, statuses advance sent → delivered → read. Save the dated
      transcript (message ids and timestamps, no customer phone numbers
      copied into the repo) as the `crm-2vi` acceptance evidence.
- [ ] **Dated Egypt pricing recorded here at procurement time** — Meta's
      per-conversation rates change and are not quoted from memory in this
      repository:

  | Item | Rate (fill at procurement) | Checked on (date) |
  | --- | --- | --- |
  | Service conversation (inside the 24h window) | _to fill_ | _to fill_ |
  | Utility / marketing template conversation | _to fill_ | _to fill_ |
  | Currency and billing account | _to fill_ | _to fill_ |

- [ ] `WhatsApp` settings screen readings recorded (inbound/outbound both
      "Configured") beside the transcript.

Known limits to state to a client until slice 5 lands: outbound free-form
replies exist only inside the 24-hour window, there is no template composer,
and media inbound is stored as a typed marker, not downloaded media.

## 5. The tunnel hostname caveat

Meta calls the callback URL from the public internet, so it must resolve to
this instance over HTTPS at all times — on the homelab that is the
Cloudflare Tunnel hostname (`crm.<domain>` → the tunnel), not the LAN
address and not a temporary tunnel URL. Two consequences:

- **The hostname is part of the Meta app configuration.** Renaming the
  tunnel hostname or letting the tunnel service issue a different one
  silently breaks inbound mail until the Meta callback is re-registered.
  Keep the hostname stable; if it must change, re-register the callback the
  same day and expect Meta's checks to fail in between.
- **A stopped tunnel is a stopped inbox.** Failures surface as missing
  messages, not errors on any screen; the settings status screen only
  proves the keys are set, not that Meta can reach the instance. Prove
  reachability from outside with a real inbound message (§4).

## Sources

- Code: `packages/Webkul/WhatsApp/src/Config/whatsapp.php`,
  `Services/WhatsAppSettingsStatus.php`, `Services/MetaWhatsAppTransport.php`,
  `Http/Controllers/WebhookController.php`; `.env.example`,
  `deploy/.env.deploy.example`.
- Tests: `tests/Feature/WhatsApp/` (webhook, inbound, outbound, transport,
  settings status with dummy-secret-absence assertions).
- Beads: `crm-2vi` (parent), `crm-2vi.1`, `crm-2vi.2` (closed, fixture
  evidence), `crm-2vi.3` (this slice; slice 5 operator-gated).
