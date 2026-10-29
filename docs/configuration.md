# Configuration

All settings are environment variables. Copy `.env.example` to `.env` to start.

## SSO and OIDC

| Variable | Default | Purpose |
|---|---|---|
| `APP_URL` | `http://localhost:8000` | Public URL of the SSO server |
| `OIDC_ISSUER` | `APP_URL` | The `iss` claim and base of every discovery URL. Must be the public URL that clients use. |
| `OIDC_ID_TOKEN_TTL` | `60` | ID token lifetime, in minutes |
| `OIDC_ACCESS_TOKEN_TTL` | `60` | Access token lifetime, in minutes |
| `OIDC_REFRESH_TOKEN_TTL` | `43200` (30 days) | Refresh token lifetime, in minutes |
| `PASSPORT_PRIVATE_KEY`, `PASSPORT_PUBLIC_KEY` | not set | Signing keys as PEM strings. If not set, the files `storage/oauth-private.key` and `storage/oauth-public.key` are used. |
| `SSO_PORTAL_SUPERADMIN_ONLY` | `true` | Only superadmins may use the portal (see [Administration](administration.md)) |
| `SSO_REGISTRATION_ENABLED` | `false` | Allow public sign-up at `/register` |

Defined in `config/oidc.php` and `config/sso.php`. Scopes and their consent-screen wording are in `config/oidc.php` under `scopes`.

## Demo client

| Variable | Default | Purpose |
|---|---|---|
| `DEMO_CLIENT_ID` | `9f3c7a52-6a0e-4c3b-9d4e-2f1a8b7c6d5e` | Client ID the seeder registers |
| `DEMO_CLIENT_SECRET` | `demo-client-secret` | Its secret |
| `DEMO_CLIENT_URL` | `http://localhost:8081` | Its URL; the seeder builds the redirect and logout URIs from it |

## Docker

These are read by `compose.yaml` and `docker/php/entrypoint.d/60-sso-bootstrap.sh`.

| Variable | Default | Purpose |
|---|---|---|
| `APP_PORT` | `8000` | Host port for the SSO server |
| `DEMO_CLIENT_PORT` | `8081` | Host port for the demo client |
| `VITE_PORT` | `5173` | Host port for the Vite dev server |
| `FORWARD_DB_PORT` | `5432` | Host port for PostgreSQL |
| `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | `sso`, `sso`, `secret` | PostgreSQL credentials |
| `SSO_BOOTSTRAP` | `true` in the `app` service | On start, installs Composer packages if missing and creates Passport keys if missing |
| `SSO_SEED` | `true` | On start, runs migrations and seeders. The seeders are safe to re-run. |
| `USER_ID`, `GROUP_ID` | `1000` | User and group the container runs as, to match file ownership on the host |

The rest (database, mail, cache, queue, session) are standard Laravel settings; see `.env.example`.

## Production checklist

- Serve over **HTTPS**, and set `APP_URL` and `OIDC_ISSUER` to the public `https://` URL.
- Set `APP_ENV=production`, `APP_DEBUG=false` and a fresh `APP_KEY`.
- Create Passport keys once (`php artisan passport:keys`) and keep them stable across deploys, either as files in `storage/` or through `PASSPORT_PRIVATE_KEY`/`PASSPORT_PUBLIC_KEY`. Changing keys invalidates every issued ID token.
- Set `SSO_SEED=false`, and change or remove the seeded `admin@sso.test` and `user@sso.test` accounts and the demo client.
- Keep `SSO_PORTAL_SUPERADMIN_ONLY=true` and `SSO_REGISTRATION_ENABLED=false` unless you need otherwise.
- Run a queue worker (`php artisan queue:work`); the Docker `queue` service does this.
