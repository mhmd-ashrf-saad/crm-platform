# Authenticated API (personal access tokens)

Sanctum personal access tokens for server-to-server and integration clients.
Tokens are per user and are managed in **Settings → User → API Tokens**
(`/admin/settings/api-tokens`), guarded by the ACL permissions
`settings.user.api_tokens`, `settings.user.api_tokens.create` and
`settings.user.api_tokens.delete`. The menu entry, settings card and breadcrumbs
are wired under Settings → User; Administrator holds them through its `all` role,
other roles must be granted them explicitly.

## Creating a token

1. Open **Settings → User → API Tokens** and click **Create Token**.
2. Give it a name, pick at least one ability and choose an expiry (30 days,
   90 days, 1 year or never).
3. Copy the token immediately: it is shown **once** and only its SHA-256 hash is
   stored. A later page load never shows it again.
4. **Revoke** deletes the token; requests using it answer 401 immediately. A user
   can only list and revoke their own tokens.

Abilities:

| Ability | Grants |
| --- | --- |
| `user.read` | `GET /api/user` |
| `leads.read` | `GET /api/v1/leads` |

## Endpoints

Both endpoints require `Authorization: Bearer <token>` and the matching token
ability; they are bearer-only and do not accept the admin session cookie. Requests
are JSON; failures answer JSON even without an `Accept` header. Each token is
throttled to 60 requests per minute. Inactive users are refused with 403.

### `GET /api/user` — ability `user.read`

Returns the authenticated user:

```json
{
  "data": {
    "id": 7,
    "name": "Sales User",
    "email": "sales@example.com",
    "role": "Manager",
    "view_permission": "global"
  }
}
```

### `GET /api/v1/leads` — ability `leads.read`

Returns up to 100 leads visible to the acting user, newest first, scoped by the
user's `view_permission`:

- `global` — every lead in scope;
- `group` — leads owned by members of the user's groups;
- `individual` — leads owned by the user.

The user's role must also hold the `leads` permission (the same permission that
guards the admin leads list; `leads.view` alone is refused with 403). Each item
carries `id`, `title`, `status`, `lead_value`, `expected_close_date`,
`closed_at`, `user_id`, `person_id`, `lead_pipeline_id`,
`lead_pipeline_stage_id`, `created_at` and `updated_at`.

## Responses

| Status | Meaning |
| --- | --- |
| `200` | Successful read. |
| `401` | Missing, unknown, expired or revoked token, or a session-cookie-only request. |
| `403` | Token lacks the endpoint's ability, the user's account is inactive, or the user's role lacks the `leads` permission. |
| `429` | The token exceeded 60 requests in a minute. |

Example:

```bash
curl -s https://crm.example.com/api/user \
  -H "Authorization: Bearer 12|example-token-not-real"
```

The status and ability matrix is pinned by
`tests/Feature/Api/SanctumApiTest.php`.
