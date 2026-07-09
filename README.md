# passportless-test

Docker stack: **Laravel 13** backend + **Vue 3** frontend. DB = **SQLite**. No Redis.

## Stack

| Service   | Tech              | Port  | URL                     |
|-----------|-------------------|-------|-------------------------|
| backend   | Laravel 13 / PHP 8.4 | 8000 | http://localhost:8000  |
| frontend  | Vue 3 + Vite      | 5173  | http://localhost:5173   |

## Quick start

```bash
docker compose up --build
```

- API: http://localhost:8000  
- SPA: http://localhost:5173  
- Vite proxies `/api` → `backend:8000`

## Layout

```
.
├── docker-compose.yml
├── docker/
│   ├── backend/     # Dockerfile + entrypoint
│   └── frontend/    # Dockerfile + entrypoint
├── backend/         # Laravel 13 app (SQLite: database/database.sqlite)
└── frontend/        # Vue 3 (create-vue) app
```

## Notes

- SQLite file: `backend/database/database.sqlite` (created/migrated on container start)
- Backend entrypoint: `composer install` if needed, key gen, migrate
- Frontend entrypoint: `npm install` if needed, then Vite dev server
- No Redis / MySQL / Postgres services
