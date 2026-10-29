# Endpoint reference

All paths are relative to the issuer URL (`OIDC_ISSUER`).

## OpenID Connect / OAuth 2.0

| Method | Path | Auth | Purpose |
|---|---|---|---|
| GET | `/.well-known/openid-configuration` | none | Discovery document |
| GET | `/oauth/jwks` | none | Public signing keys (JWKS) |
| GET | `/oauth/authorize` | browser session | Start sign-in; shows the consent screen |
| POST | `/oauth/authorize` | browser session | Approve consent |
| DELETE | `/oauth/authorize` | browser session | Deny consent |
| POST | `/oauth/token` | client credentials | Exchange a code or refresh token for tokens |
| POST | `/oauth/token/refresh` | browser session | Passport's own token refresh (not used by OIDC clients) |
| GET, POST | `/oauth/userinfo` | Bearer access token | User claims for the granted scopes |
| POST | `/oauth/revoke` | client credentials (Basic or form) | Revoke an access or refresh token (RFC 7009); throttled |
| GET | `/oauth/logout` | browser session | RP-initiated logout (`id_token_hint`, `client_id`, `post_logout_redirect_uri`, `state`) |

Supported values, as advertised by discovery:

- `response_types_supported`: `code`
- `grant_types_supported`: `authorization_code`, `refresh_token`, `client_credentials`
- `token_endpoint_auth_methods_supported`: `client_secret_post`, `client_secret_basic`, `none`
- `code_challenge_methods_supported`: `S256`, `plain` (use `S256`)
- `id_token_signing_alg_values_supported`: `RS256`

## Sign-in pages

| Method | Path | Purpose |
|---|---|---|
| GET | `/login?service=<client id>` | Login page. `service` is display-only; see [Security](security.md#the-service-parameter). |
| POST | `/login` | Submit credentials |
| POST | `/logout` | Sign out of the SSO portal |
| GET | `/forgot-password`, `/reset-password/{token}` | Password reset |
| GET | `/register` | Self-registration (404 unless `SSO_REGISTRATION_ENABLED=true`) |
| GET | `/.well-known/passkey-endpoints` | Where to enrol and manage passkeys |

Run `php artisan route:list` for the full list, including the portal and admin routes.
