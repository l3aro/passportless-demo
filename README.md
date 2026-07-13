# passportless-test

Docker stack: **Laravel 13** backend + **Vue 3** frontend + **nginx** gateway. DB = **SQLite**. No Redis. No host ports.

## Stack

| Service  | Tech                 | Internal | Role                          |
|----------|----------------------|----------|-------------------------------|
| backend  | Laravel 13 / PHP 8.4 | 8000     | API                           |
| frontend | Vue 3 + Vite         | 5173     | SPA                           |
| app      | nginx                | 8080     | `/api` → backend, else → frontend |

Traefik (via `docker-compose.override.yml`) routes host → `app:8080`.

## Quick start

```bash
# local override is gitignored — create/edit docker-compose.override.yml for Traefik
docker compose up --build -d
```

- Public entry: Traefik Host `APP_DOMAIN` (default `passportless-test.rezonia.com`) → `app:8080`
- `/api/*` → backend
- everything else → frontend (Vite HMR websockets supported)

## Layout

```
.
├── docker-compose.yml
├── docker-compose.override.yml   # gitignored — Traefik labels
├── docker/
│   ├── backend/
│   ├── frontend/
│   └── nginx/default.conf
├── backend/
└── frontend/
```

## Auth (Passportless cookie SPA)

Package: `l3aro/passportless-for-laravel` **^1.2.0**. Access + refresh tokens live in **HttpOnly cookies** (never localStorage). Short access (15m), long refresh (30d), **rotate on refresh**.

Host app uses package built-ins only:

- **Cookie auth**: guard reads access cookie when no `Authorization: Bearer` (no host cookie middleware)
- **CSRF**: package alias `passportless.csrf` / `passportless.csrf:passportless-admin` on unsafe cookie writes
- **SPA routes**: `Route::passportlessSpaAuth` registers login, refresh, and logout flows for each guard
- **Diagnostics**: `php artisan passportless:doctor` validates guard, cookie, CORS, and migration setup

Two identity realms (separate models, guards, cookies):

| Realm | Model | Guard | Cookie prefix | Vue routes |
|-------|-------|-------|---------------|------------|
| User | `User` | `passportless` | `passportless_*` | `/login`, `/profile` |
| Staff | `Staff` | `passportless-admin` | `passportless_admin_*` | `/admin/login`, `/admin` |

### User API

| Method | Path | Notes |
|--------|------|--------|
| POST | `/api/auth/login` | user cookies |
| POST | `/api/auth/refresh` | refresh path-scoped |
| POST | `/api/auth/logout` | needs `X-CSRF-TOKEN` from user CSRF cookie |
| GET | `/api/auth/me` | `auth:passportless` |

### Staff API

| Method | Path | Notes |
|--------|------|--------|
| POST | `/api/auth/admin/login` | staff cookies |
| POST | `/api/auth/admin/refresh` | admin refresh path-scoped |
| POST | `/api/auth/admin/logout` | needs staff CSRF cookie header |
| GET | `/api/auth/admin/me` | `auth:passportless-admin` |

Seed:

- Users: `demo@example.com` / `password`, `admin@example.com` / `admin123`
- Staff: `staff@example.com` / `staff123`

```bash
docker compose exec backend php artisan migrate --force
docker compose exec backend php artisan db:seed --force
```

Env (minutes): `PASSPORTLESS_ACCESS_TOKEN_EXPIRATION=15`, `PASSPORTLESS_REFRESH_TOKEN_EXPIRATION=43200`

## Notes

- No published host ports — access only via Traefik / docker network
- SQLite: `backend/database/database.sqlite`
- Stack name default: `passportless-test`
- Override example ships as `docker-compose.override.yml` (ignored by git)
