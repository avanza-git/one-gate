# Integrating a client app

Any standard OpenID Connect library works. The examples below use `https://sso.example.com` as the SSO URL (locally, `http://localhost:8000`).

A complete working example without dependencies is in [`docker/demo-client/index.php`](../docker/demo-client/index.php).

## 1. Register the app

A superadmin creates the client in **Admin → Clients**:

| Field | Notes |
|---|---|
| Name, description, logo URL | Shown on the login and consent screens |
| Redirect URIs | One per line. They must match **exactly** what the app sends as `redirect_uri`. |
| Post-logout redirect URIs | Where the app may send users after logout |
| Confidential | On for server-side apps that can keep a secret. Off for SPAs and mobile apps, which must use PKCE. |
| Skip consent | For trusted first-party apps |

Saving shows the **client ID** and, for confidential clients, the **client secret**. The secret is shown only once; you can regenerate it later.

## 2. Discovery

```
GET https://sso.example.com/.well-known/openid-configuration
```

This returns every endpoint URL, the supported scopes, claims and algorithms. Point your library at the issuer URL and it will find the rest.

## 3. Sign-in (authorization code + PKCE)

**a. Send the user to the authorize endpoint.**

```
GET https://sso.example.com/oauth/authorize
    ?client_id=<CLIENT_ID>
    &redirect_uri=https://app.example.com/callback
    &response_type=code
    &scope=openid profile email roles groups
    &state=<random>
    &nonce=<random>
    &code_challenge=<BASE64URL(SHA256(verifier))>
    &code_challenge_method=S256
```

If the user isn't signed in, they see `/login?service=<CLIENT_ID>` with your app's name and logo. After sign-in (and consent, unless skipped) they come back to:

```
https://app.example.com/callback?code=<CODE>&state=<state>
```

Check that `state` matches the value you sent. If the user denies consent, you get `error=access_denied` instead.

**b. Exchange the code for tokens** (server-to-server):

```bash
curl -X POST https://sso.example.com/oauth/token \
  -d grant_type=authorization_code \
  -d client_id=<CLIENT_ID> \
  -d client_secret=<CLIENT_SECRET> \
  -d redirect_uri=https://app.example.com/callback \
  -d code=<CODE> \
  -d code_verifier=<verifier>
```

Public clients leave out `client_secret`. The response:

```json
{
  "token_type": "Bearer",
  "expires_in": 3600,
  "access_token": "…",
  "refresh_token": "…",
  "id_token": "…"
}
```

**c. Verify the ID token.** Fetch the keys from `/oauth/jwks` and check:

- the RS256 signature (match on `kid`);
- `iss` equals the issuer;
- `aud` equals your client ID;
- `exp` is in the future;
- `nonce` equals the value you sent.

## Scopes and claims

| Scope | Claims |
|---|---|
| `openid` (required) | `sub` (user ID), plus `iss`, `aud`, `exp`, `iat`, `auth_time`, `nonce`, `at_hash` in the ID token |
| `profile` | `name`, `preferred_username` (the email), `updated_at` |
| `email` | `email`, `email_verified` |
| `roles` | `roles`, `permissions` (including those inherited through groups) |
| `groups` | `groups` (list of group slugs) |
| `offline_access` | Shown on the consent screen as "Stay signed in while you are away" |

The same claims are returned by userinfo:

```bash
curl https://sso.example.com/oauth/userinfo -H "Authorization: Bearer <ACCESS_TOKEN>"
```

## Token lifetimes

| Token | Default | Env var |
|---|---|---|
| ID token | 60 min | `OIDC_ID_TOKEN_TTL` |
| Access token | 60 min | `OIDC_ACCESS_TOKEN_TTL` |
| Refresh token | 30 days | `OIDC_REFRESH_TOKEN_TTL` |
| Authorization code | 10 min | (fixed) |

## Refreshing tokens

```bash
curl -X POST https://sso.example.com/oauth/token \
  -d grant_type=refresh_token \
  -d refresh_token=<REFRESH_TOKEN> \
  -d client_id=<CLIENT_ID> \
  -d client_secret=<CLIENT_SECRET>
```

## Logout

Send the browser to the end-session endpoint:

```
GET https://sso.example.com/oauth/logout
    ?id_token_hint=<ID_TOKEN>
    &post_logout_redirect_uri=https://app.example.com/
    &state=<random>
```

- This ends the SSO session and revokes the user's tokens for your app.
- `post_logout_redirect_uri` must be registered on the client, otherwise you get a 400 error.
- Without `id_token_hint`, pass `client_id` so the redirect URI can be checked.
- Without a redirect URI, the user lands on the SSO login page with "You have been signed out."

## Revoking a token

```bash
curl -X POST https://sso.example.com/oauth/revoke \
  -u <CLIENT_ID>:<CLIENT_SECRET> \
  -d token=<ACCESS_OR_REFRESH_TOKEN>
```

The endpoint returns `200` even if the token is unknown (RFC 7009), and `401` if client authentication fails. You can only revoke your own client's tokens.
