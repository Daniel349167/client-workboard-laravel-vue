# Client Workboard

[![Verify Client Workboard](https://github.com/Daniel349167/client-workboard-laravel-vue/actions/workflows/verify.yml/badge.svg)](https://github.com/Daniel349167/client-workboard-laravel-vue/actions/workflows/verify.yml)

Full Stack task and operations dashboard built with Laravel, Vue 3 and TailwindCSS.

The project is split into two apps:

- `backend`: Laravel 10 REST API with JWT authentication, user-scoped tasks, filters, validation and dashboard metrics.
- `frontend`: Laravel + Inertia + Vue 3 client that consumes the API, stores the JWT locally and renders dashboard/task workflows.

It is designed as a portfolio project for reviewing real product work: authentication, API boundaries, business rules, tests, frontend state and a reproducible local setup.

![Client Workboard dashboard with authenticated task metrics](docs/client-workboard-dashboard.png)

## Stack

- PHP 8.2, Laravel 10
- Vue 3, Inertia.js, TailwindCSS, Axios
- JWT authentication with `tymon/jwt-auth`
- SQLite for local development
- PHPUnit feature tests

## Features

- Register and log in with JWT-based API authentication.
- View a dashboard with totals by status and completion rate.
- List tasks with `status`, `priority` and text search filters.
- Create items and advance their status from the UI; update and delete tasks through REST endpoints.
- Prevent edits on completed tasks with a `409 Conflict` business rule.
- Keep every task scoped to the authenticated user.

## Local Setup

Install and run the API:

```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
php artisan jwt:secret
touch database/database.sqlite
php artisan migrate --seed
php artisan serve --host=127.0.0.1 --port=8000
```

Install and run the frontend:

```bash
cd frontend
composer install
npm install
cp .env.example .env
php artisan key:generate
npm run dev
php artisan serve --host=127.0.0.1 --port=8001
```

Open `http://127.0.0.1:8001`.

Demo credentials:

- Email: `demo@example.com`
- Password: `password`

## Verification

```bash
cd backend
php artisan test

cd ../frontend
npm run build
php artisan test
```

## API Overview

Protected endpoints require:

```http
Authorization: Bearer <token>
Accept: application/json
```

| Method | Endpoint | Purpose |
| --- | --- | --- |
| `POST` | `/api/auth/register` | Create a user |
| `POST` | `/api/auth/login` | Start session |
| `GET` | `/api/me` | Current user |
| `GET` | `/api/dashboard` | Task metrics |
| `GET` | `/api/tasks` | Filtered task list |
| `POST` | `/api/tasks` | Create task |
| `PUT` | `/api/tasks/{id}` | Update task |
| `PATCH` | `/api/tasks/{id}/status` | Change task status |
| `DELETE` | `/api/tasks/{id}` | Delete task |

## Architecture Notes

- The frontend is a separate Laravel/Inertia app to keep routing and rendering simple while consuming the API with Axios.
- The backend owns validation, task ownership and business rules; the UI only sends user intent.
- SQLite keeps local review fast, but the schema can be moved to MySQL or PostgreSQL by changing Laravel `DB_*` variables.
- The selected rule that completed tasks cannot be edited is intentionally enforced server-side, so it remains true regardless of the client.
