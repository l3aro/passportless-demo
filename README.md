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

Package: `l3aro/passportless-for-laravel`. Access + refresh tokens live in **HttpOnly cookies** (never localStorage). Short access (15m), long refresh (30d), **rotate on refresh**.

| Method | Path | Notes |
|--------|------|--------|
| POST | `/api/auth/login` | sets access + refresh + CSRF cookies |
| POST | `/api/auth/refresh` | rotates pair (refresh cookie path-scoped) |
| POST | `/api/auth/logout` | revokes session; needs `X-CSRF-TOKEN` |
| GET | `/api/auth/me` | requires access cookie |

Seed users: `demo@example.com` / `password`, `admin@example.com` / `admin123`

```bash
docker compose exec backend php artisan db:seed --force
```

Env (minutes): `PASSPORTLESS_ACCESS_TOKEN_EXPIRATION=15`, `PASSPORTLESS_REFRESH_TOKEN_EXPIRATION=43200`

## Notes

- No published host ports — access only via Traefik / docker network
- SQLite: `backend/database/database.sqlite`
- Stack name default: `passportless-test`
- Override example ships as `docker-compose.override.yml` (ignored by git)
