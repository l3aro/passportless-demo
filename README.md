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

## Notes

- No published host ports — access only via Traefik / docker network
- SQLite: `backend/database/database.sqlite`
- Stack name default: `passportless-test`
- Override example ships as `docker-compose.override.yml` (ignored by git)
