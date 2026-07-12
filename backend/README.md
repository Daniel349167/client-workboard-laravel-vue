# Client Workboard API

REST API for a small operations workboard. It issues JWT tokens, keeps every task scoped to its owner and enforces the rule that completed work cannot be changed accidentally.

## What it demonstrates

- Laravel 12 REST endpoints with JSON responses.
- JWT authentication using `tymon/jwt-auth`.
- Per-email/IP login throttling, per-IP registration throttling and 12-character strong-password validation.
- Environment-driven CORS allowlisting instead of a wildcard origin.
- Form Request validation and consistent API resources.
- Ownership checks built into every task query.
- Filterable task list, dashboard metrics and state transitions.
- A server-side `409 Conflict` rule for completed tasks.

## Run locally

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan jwt:secret
touch database/database.sqlite
php artisan migrate --seed
php artisan serve --host=127.0.0.1 --port=8000
```

Windows PowerShell uses this command to create the local database file:

```powershell
New-Item -ItemType File -Force database\database.sqlite
```

The seeded account is `demo@example.com` / `password`.

## Endpoints

| Method | Endpoint | Description |
| --- | --- | --- |
| `POST` | `/api/auth/register` | Register and receive a token |
| `POST` | `/api/auth/login` | Start a session |
| `GET` | `/api/me` | Return the signed-in user |
| `POST` | `/api/auth/logout` | Invalidate the current token |
| `GET` | `/api/dashboard` | Return task totals by status |
| `GET` | `/api/tasks` | List the current user's tasks |
| `POST` | `/api/tasks` | Create a task |
| `GET` | `/api/tasks/{id}` | Read one owned task |
| `PUT` | `/api/tasks/{id}` | Update a task that is still open |
| `PATCH` | `/api/tasks/{id}/status` | Move a task through its workflow |
| `DELETE` | `/api/tasks/{id}` | Delete an owned task |

Protected requests require `Authorization: Bearer <token>`. The list supports `status`, `priority` and `search` query filters.

New passwords require at least 12 characters with upper- and lowercase letters, a number and a symbol. `CORS_ALLOWED_ORIGINS` is a comma-separated list and defaults to the local web client. JWT access tokens expire after 60 minutes unless `JWT_TTL` is changed.

## Verify

```bash
php artisan test
composer audit
```

The test suite covers password policy, login throttling, CORS allowlisting, JWT invalidation, registration, login, direct and list-level task ownership, filters, creation, dashboard counts and the completed-task rule.
