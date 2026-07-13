# passportless-test

This repository is a demo and integration-test application for [Passportless for Laravel](https://github.com/l3aro/passportless-for-laravel), a passwordless authentication package for Laravel applications. It provides a runnable Laravel API, Vue SPA, and Docker-based development environment for testing the package end to end.

Docker stack: **Laravel 13** backend + **Vue 3** frontend + **nginx** gateway. DB = **SQLite**. Base compose publishes no host ports; choose an access option below.

## Stack

| Service  | Tech                 | Internal | Role                          |
|----------|----------------------|----------|-------------------------------|
| backend  | Laravel 13 / PHP 8.4 | 8000     | API                           |
| frontend | Vue 3 + Vite         | 5173     | SPA                           |
| app      | nginx                | 8080     | `/api` → backend, else → frontend |

Access the app through either Traefik or a direct host-port mapping. The base compose file intentionally publishes no host ports.

## Quick start

Prerequisites:

- Docker Engine and Docker Compose v2
- A working Traefik instance on the `traefik_proxy` network (Traefik option only)

After starting the stack with either access option, initialize the local login accounts:

```bash
docker compose exec backend php artisan migrate --force
docker compose exec backend php artisan db:seed --force
```

### Option A: Traefik

Use this when Traefik already routes Docker services. The example is generic and contains no deployment-specific credentials or database data:

```bash
cp docker-compose.override.example.yml docker-compose.override.yml
APP_DOMAIN=passportless.localhost docker compose up --build -d
```

Open `http://passportless.localhost`. For another hostname, set `APP_DOMAIN` and point DNS (or `/etc/hosts`) at the Traefik host. Do not use this option without a running Traefik instance attached to `traefik_proxy`.

### Option B: map the app port directly

Use this when Traefik is unavailable. Create the gitignored `docker-compose.override.yml` with:

```yaml
services:
  app:
    ports:
      - "${APP_PORT:-8080}:8080"
```

Then start the stack:

```bash
docker compose up --build -d
```

Open `http://localhost:8080`. Set `APP_PORT` to another free host port when needed, for example `APP_PORT=8181 docker compose up -d`.

Choose one access option at a time. If you already have a Traefik override, replace it with the port-mapping override or remove it before using Option B.

## Layout

```
.
├── docker-compose.yml
├── docker-compose.override.example.yml # copy to docker-compose.override.yml for Traefik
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

- Base compose publishes no host ports. Use Traefik or the direct port-mapping option above.
- SQLite: `backend/database/database.sqlite`
- Stack name default: `passportless-test`
- Override template: `docker-compose.override.example.yml` (copy it to the ignored `docker-compose.override.yml`)
- The nginx gateway waits for healthy backend/frontend services and restarts automatically after Docker daemon or host recovery.
- The scheduler service runs Laravel scheduled tasks, including stale Passportless token pruning.
- If a daemon restart leaves a service stopped, rerun `docker compose up -d`; health checks ensure the gateway starts only after its upstreams are ready.
