# Development

## With Docker (recommended)

```bash
cp .env.example .env
docker compose up -d
```

| Service | What it does |
|---|---|
| `app` | The SSO server on :8000. On start it runs migrations, creates Passport keys and seeds data (`SSO_BOOTSTRAP`, `SSO_SEED`). |
| `queue` | Queue worker |
| `vite` | `npm install && npm run dev` on :5173 (hot reload) |
| `pgsql` | PostgreSQL 17 |
| `demo-client` | Example client app on :8081 (`docker/demo-client/index.php`) |

Run commands inside the container:

```bash
docker compose exec app php artisan test --compact
```

## Without Docker

Needs PHP 8.5, Composer, Node and a database. SQLite works: set `DB_CONNECTION=sqlite`.

```bash
composer setup          # install, .env, key, migrate, npm install, build
php artisan passport:keys
php artisan db:seed
composer dev            # runs `php artisan dev` (the dev processes, including Vite)
```

## Seed data

`database/seeders/DatabaseSeeder.php` creates the permissions, the `superadmin` and `user` roles, the `staff` group, two accounts (`admin@sso.test` and `user@sso.test`, password `password`) and the demo client. It is safe to run more than once.

## Tests and code quality

| Task | Command |
|---|---|
| Run all tests (Pest) | `php artisan test --compact` |
| Run one file or test | `php artisan test --compact tests/Feature/Oidc/LoginServiceTest.php` or `--filter=name` |
| Format PHP | `vendor/bin/pint --dirty` |
| Static analysis | `vendor/bin/phpstan analyse --memory-limit=1G` |
| Type-check TypeScript | `npm run types:check` |
| Lint and format frontend | `npm run check` (fix with `npm run check:fix`) |
| Everything CI runs | `composer ci:check` |

Note that PHPStan crashes with the default 128M memory limit, hence `--memory-limit=1G`.

Tests live in `tests/Feature`, grouped by area:

- `Oidc/`: the authorization code flow, discovery, logout, revocation and the login `service`.
- `Auth/`: login, 2FA, password reset and the portal restriction.
- `Admin/` and `Settings/`: the admin console and user settings.

Shared helpers such as `createOAuthClient()` and `pkceChallenge()` are in `tests/Pest.php`.

## CI

`.github/workflows/tests.yml` runs `composer setup` and then `composer ci:check`: frontend checks, TypeScript, Pint, PHPStan and Pest.

## Conventions

- Put business logic in **Action classes** in `app/Actions/<Area>/`. Each has one `handle()` method and takes its dependencies through the constructor. Controllers, middleware and providers call actions.
- Frontend code calls backend routes through **Wayfinder** imports from `@/routes` and `@/actions`, never hard-coded URLs.
- Pages are Inertia React components in `resources/js/pages`.
- Every change needs a Pest test. Run Pint before committing.
- More rules for contributors and AI assistants are in `CLAUDE.md`.
