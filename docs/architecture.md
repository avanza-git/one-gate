# Architecture

## Stack

| Layer | Technology |
|---|---|
| Backend | PHP 8.5, Laravel 13 |
| OAuth 2.0 / OIDC | Laravel Passport, extended in `app/Oidc` |
| Authentication | Laravel Fortify (password, 2FA), passkeys |
| Roles and permissions | spatie/laravel-permission, plus groups |
| Frontend | Inertia v3, React, TypeScript, Wayfinder |
| Database | PostgreSQL (Docker), SQLite (tests) |

## Folder map

| Path | What lives there |
|---|---|
| `app/Actions/` | Business logic as single-purpose Action classes with a `handle()` method |
| `app/Actions/Oidc/` | ID tokens, claims, logout, revocation, resolving the app that is signing in |
| `app/Actions/Clients/`, `Users/`, `Roles/`, `Tokens/` | Admin console and settings operations |
| `app/Oidc/` | Passport extensions: auth code grant, `id_token` response, signing key |
| `app/Models/Passport/Client.php` | Client model (logo, description, post-logout URIs, skip consent, `homeUrl()`) |
| `app/Http/Controllers/Oidc/` | Discovery, JWKS, userinfo, revoke, logout |
| `app/Http/Controllers/Admin/` | Admin console (clients, users, roles, groups) |
| `app/Http/Controllers/Settings/` | User settings (profile, security, applications, sessions) |
| `app/Http/Middleware/` | `EnsureUserIsActive`, `EnsureSuperAdminPortalAccess` (`portal` alias) |
| `app/Providers/AppServiceProvider.php` | Passport/OIDC configuration, consent screen |
| `app/Providers/FortifyServiceProvider.php` | Login logic, login page props, rate limits |
| `routes/oidc.php` | OIDC endpoints (Passport registers `/oauth/authorize` and `/oauth/token`) |
| `routes/web.php`, `settings.php`, `admin.php` | Portal pages |
| `config/oidc.php`, `config/sso.php` | Issuer, token lifetimes, scopes, portal options |
| `resources/js/pages/` | Inertia pages (`auth/login.tsx`, `oauth/authorize.tsx`, admin, settings) |
| `docker/demo-client/index.php` | A dependency-free example client app |

## Sign-in flow

```
Client app                 SSO server                                    Browser
──────────                 ──────────                                    ───────
1. redirect ─────────────► GET /oauth/authorize?client_id=…&code_challenge=…
                           not signed in → saves the URL in the session (url.intended)
                           redirects to  /login?service=<client_id>  ──► login page
                                                                         "Sign in to continue to <App>"
2.                         POST /login  (password / passkey / 2FA)
                           redirects back to the saved /oauth/authorize URL
3.                         consent screen (skipped for trusted apps) ──► Approve
4. ◄────────────────────── redirect_uri?code=…&state=…
5. POST /oauth/token ────► access_token, id_token, refresh_token
6. GET /oauth/userinfo ──► claims
```

### How the login page knows the app

- **`ResolveAuthorizingClient`** (`app/Actions/Oidc/ResolveAuthorizingClient.php`) takes a URL. If the URL is `/oauth/authorize`, it returns the non-revoked client named by its `client_id`; otherwise `null`.
- **Guest redirect** (`bootstrap/app.php`, `redirectGuestsTo`): when a guest hits `/oauth/authorize`, it redirects to `/login?service=<client id>`. Every other guest goes to plain `/login`.
- **Login page props** (`FortifyServiceProvider::authorizingService()`): the `service` prop (`name`, `url`, `logo_url`) comes from the session's `url.intended`, **never** from the `?service=` query. The query parameter is only there so the address bar looks like CAS. See [Security](security.md#the-service-parameter).
- **`Client::homeUrl()`** turns the client's first redirect URI into its origin (for example `https://app.example.com`). The login page and the "Applications" settings page use it.

### Portal restriction

With `SSO_PORTAL_SUPERADMIN_ONLY=true`:

- The login logic in `FortifyServiceProvider` refuses non-superadmins **unless** they are in the middle of an authorize request for a real client (checked with `ResolveAuthorizingClient`).
- The `portal` middleware signs out non-superadmins who reach portal pages some other way, for example after a passkey login or from an older session.

### ID tokens

`app/Oidc/IdTokenResponse.php` adds an `id_token` to the token response whenever the `openid` scope was granted. `IssueIdToken` signs it with RS256 using the Passport key; the key's `kid` is published at `/oauth/jwks`. Claims come from `BuildUserClaims` (see [Integrating a client](integrating-a-client.md#scopes-and-claims)).

### Roles, permissions and groups

Users get roles directly or through groups. `User::allRoleNames()` and `allPermissionNames()` merge both. A `Gate::before` hook in `AppServiceProvider` grants permissions that come through groups. The permission names are in `app/Enums/Permission.php`.
