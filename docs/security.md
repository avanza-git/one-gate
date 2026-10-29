# Security

## Protocol

- **Authorization code flow only.** The implicit and password grants aren't offered, and the device code grant is turned off.
- **PKCE**: public clients must send it, and every client should. Use `S256`.
- **Exact redirect URIs**: `redirect_uri` must match one registered on the client exactly. Authorization codes expire after 10 minutes and can be used once.
- **Signed ID tokens**: RS256 with the Passport private key, published at `/oauth/jwks`. Clients must check `iss`, `aud`, `exp` and `nonce`.
- **Consent**: users approve the scopes for each app, unless a superadmin marks the app as a trusted first-party app ("skip consent").
- **Revoked clients** are refused at `/oauth/authorize`, at token revocation and on the login page.

## The `service` parameter

When an app sends a user to sign in, the login URL looks like `/login?service=<client id>`, similar to CAS. That parameter is **for display only, and the server never trusts it**:

- The app name, logo and URL on the login page come from the authorize request saved in the user's session (`url.intended`). Passport already checked that request: the client exists and the redirect URI is registered.
- After login the user goes back to that saved request, never to anything in `?service=`.

So editing the URL to another client's ID, or to anything else, can't change which app is shown or where the user ends up. There is no open redirect and no way to show a fake app name. The tests in `tests/Feature/Oidc/LoginServiceTest.php` cover this.

## Logout

- `post_logout_redirect_uri` must be registered on the client. Anything else is rejected with a 400 error.
- A logout request with an `id_token_hint` for a different user doesn't sign out the current user.
- Logging out revokes the user's tokens for that app.

## Accounts and sessions

- **Portal restriction**: by default only superadmins can use the portal. Other users can only sign in to client apps. This is enforced at login and again on every portal request (`EnsureSuperAdminPortalAccess`).
- **Disabled accounts** can't sign in, and anyone already signed in is logged out on their next request (`EnsureUserIsActive`). This also covers passkey logins.
- **Two-factor authentication** (TOTP with recovery codes) and **passkeys** are available to every user.
- Changing security settings requires confirming the password again.
- Admins can end a user's sessions and revoke all their tokens. Users can revoke an app's access and sign out other browsers themselves.

## Rate limits

| What | Limit |
|---|---|
| Login | 5 per minute per email and IP |
| Two-factor challenge | 5 per minute per login attempt |
| Passkey login | 10 per minute per credential (or session) and IP |
| Password change, signing out other sessions | 6 per minute |
| Token revocation | 60 per minute (Laravel's default `throttle`) |

## Secrets

- Client secrets are stored hashed and shown only once.
- Keep the Passport private key and `APP_KEY` secret and out of git (`storage/*.key` is git-ignored).
- In production, change the demo client and seeded accounts. See the [production checklist](configuration.md#production-checklist).

## Reporting a vulnerability

Please report security issues privately to the maintainers, not in a public issue.
