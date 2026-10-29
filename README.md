# Laravel SSO

A single sign-on server for your organisation's applications. It is an **OpenID Connect provider** built on Laravel 13, Passport, Fortify and Inertia (React).

Apps send users to the SSO to sign in. The login page shows which app they are signing in to (CAS-style: `/login?service=<client id>`). After sign-in the user is sent back to the app with an authorization code.

## Features

- **OpenID Connect**: authorization code flow with PKCE, signed ID tokens (RS256), userinfo, discovery, JWKS, token revocation (RFC 7009) and RP-initiated logout.
- **Consent screen** for each app, which trusted first-party apps can skip.
- **Sign-in options**: password, passkeys and two-factor authentication (TOTP).
- **Admin console** for client applications, users, roles, permissions and groups.
- **User settings**: profile, security, connected applications and active sessions.
- **Portal restriction**: only superadmins can use the SSO portal itself. Everyone can still sign in to client apps.

## Quick start (Docker)

```bash
cp .env.example .env
docker compose up -d
```

| Service | URL |
|---|---|
| SSO server | http://localhost:8000 |
| Demo client app | http://localhost:8081 |
| Vite dev server | http://localhost:5173 |

Seeded accounts (password `password` for both):

| Email | Role |
|---|---|
| `admin@sso.test` | superadmin (can use the portal and admin console) |
| `user@sso.test` | regular user (can sign in to client apps only) |

Open http://localhost:8081 and click **Sign in with SSO** to try the full flow.

## Documentation

**Integrating an application**
- [Integrating a client app](docs/integrating-a-client.md): register an app, run the sign-in flow, read claims, log out.
- [Endpoint reference](docs/endpoints.md)

**Running and administering the SSO**
- [Administration](docs/administration.md): clients, users, roles, groups, portal access.
- [Configuration](docs/configuration.md): environment variables and production notes.

**Working on this codebase**
- [Architecture](docs/architecture.md)
- [Development](docs/development.md): local setup, tests, code quality, CI.

**Everyone**
- [Security](docs/security.md)
