# Lead capture intake webhook

Server-to-server intake for a client's website backend: one form, one key,
one endpoint. The public embeddable form (`POST /web-forms/forms/{id}`) is
unchanged; this endpoint needs no browser and no session.

## Generating the key

1. Open **Settings → Other Settings → Web Forms**, edit the form.
2. In the **Lead Intake Webhook** section, click **Generate key**
   (or **Regenerate key**).
3. Copy the key immediately. It is shown **once**; only its SHA-256 hash is
   stored. Regenerating invalidates the previous key at once. **Revoke key**
   deletes the hash; intake then answers 401 for every key.

The plain key is 32 random bytes, base64url-encoded, prefixed `lc_`
(placeholder: `lc_example-key-not-real`). Treat it as a secret: keep it in
the website backend's environment, never in browser code or a repository.

## Endpoint

```
POST /api/v1/web-forms/{form_id}/intake
X-Lead-Capture-Key: lc_...
Content-Type: application/json
```

`{form_id}` is the numeric web form id (the same id the public form posts
to), or the form's `form_id` string. Authentication is the per-form key
only; there is no CSRF token and no session.

## Payload

Same shape as a public form submission — only attributes exposed on the
form are read; anything else is ignored (see "Stripping" below):

```json
{
  "leads": {
    "title": "Website enquiry from the contact page"
  },
  "persons": {
    "name": "Visitor Name",
    "emails": [{ "value": "visitor@example.com", "label": "work" }],
    "contact_numbers": [{ "value": "+20 100 000 0000", "label": "mobile" }]
  }
}
```

A contact is required: at least one email, or at least one contact number.
A returning email attaches the lead to the existing person instead of
creating a duplicate contact.

File and image attributes cannot be sent here — they answer 422. Use the
public form for uploads.

## Responses

| Status | Meaning |
| ------ | ------- |
| `201` | Created. Body: `{"lead_id": 123, "person_id": 45}` |
| `200` | Idempotent replay. Same ids as the first call, plus header `X-Idempotent-Replay: true`. No new rows, no events. |
| `401` | Key missing, wrong, revoked, regenerated-away, the form does not exist, or the form has no key configured. Body: `{"message": "Invalid lead capture key."}` |
| `403` | The form captures only a person (`create_lead` off), so it cannot accept lead intake. |
| `422` | Validation failed. Body: `{"message": "...", "errors": {"leads.title": ["..."]}}` — required-on-form attribute missing, malformed email, file attribute present, or empty body. |
| `429` | More than 60 requests in a minute from one IP to one form. |

## Stripping

The payload cannot set the lead's owner, status, source, pipeline or
stage, and cannot attach the lead to a person chosen by id. Payload values
for `user_id`, `status`, `lead_source_id` and `persons.id` are ignored:
the form's configured sales owner and source always win, the lead starts
in status 1 in the form's pipeline first stage, and the contact is matched
by email only.

## Idempotency

Send an `Idempotency-Key` header to make retries safe:

```
Idempotency-Key: 7d3f1c2a-...your-stable-id...
```

- With the header: the first successful call stores `(form, key) → ids`.
  A repeat call with the same key answers `200` with the same ids and
  `X-Idempotent-Replay: true`, creating nothing. Only successful captures
  are stored — a `422`'s key is not burned, so fix the payload and retry
  with the same key.
- Without the header: every call creates a new lead (new-lead-per-call).

## curl examples

```bash
# Create a lead
curl -s -X POST "https://crm.example.com/api/v1/web-forms/7/intake" \
  -H "X-Lead-Capture-Key: lc_example-key-not-real" \
  -H "Idempotency-Key: enquiry-2026-0001" \
  -H "Content-Type: application/json" \
  -d '{"leads":{"title":"Contact page enquiry"},"persons":{"name":"Visitor","emails":[{"value":"visitor@example.com","label":"work"}]}}'
# 201 {"lead_id":101,"person_id":55}

# The same call again (safe retry)
curl -s -i -X POST "https://crm.example.com/api/v1/web-forms/7/intake" \
  -H "X-Lead-Capture-Key: lc_example-key-not-real" \
  -H "Idempotency-Key: enquiry-2026-0001" \
  -H "Content-Type: application/json" \
  -d '{"leads":{"title":"Contact page enquiry"},"persons":{"name":"Visitor","emails":[{"value":"visitor@example.com","label":"work"}]}}'
# 200 {"lead_id":101,"person_id":55}  +  X-Idempotent-Replay: true
```

## Key lifecycle

- **Generate**: hash stored, last-used cleared, plaintext shown once.
- **Use**: every correct-key call stamps `intake_key_last_used_at`
  (visible on the form's edit screen as "Last used").
- **Regenerate**: old key stops working immediately.
- **Revoke**: hash deleted; the endpoint answers 401 until a new key is
  generated.
- **Rotate on suspicion of leak**: regenerate, update the website backend,
  and the old key is dead everywhere.

The key is per form, not per instance: one leaked key exposes only that
form's intake, and revoking it breaks only that form's integration.

## Operator note (not yet proven live)

The status-code matrix above is pinned by
`tests/Feature/LeadCapture/LeadIntakeWebhookTest.php`. A live `curl`
against a deployed instance (DNS, TLS, the website's own caller code) is
an operator manual step and is not claimed by the test suite.
