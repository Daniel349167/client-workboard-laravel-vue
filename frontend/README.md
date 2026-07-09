# Client Workboard Web Client

Vue 3 and Inertia client for the Client Workboard API. It gives a signed-in user a focused place to review work, create tasks, filter the queue and move active tasks forward.

## Stack

- Laravel 10 and Inertia.js for server-rendered routes.
- Vue 3 composition API for the interface.
- Tailwind CSS for responsive visual treatment.
- Axios for the separately deployed REST API.
- Local storage for the short-lived demo JWT.

## Run locally

The API must be available at `http://127.0.0.1:8000` first.

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
npm run dev
php artisan serve --host=127.0.0.1 --port=8001
```

Open `http://127.0.0.1:8001`. The default API URL is controlled by `VITE_API_URL` in `.env`.

Use `demo@example.com` / `password` after seeding the API.

## User flows

- Sign in through the API and keep the token only in the active browser.
- Inspect dashboard totals and completion rate.
- Filter tasks by status, priority and free-text search.
- Create an item with due date, priority and context.
- Advance pending work to in-progress, then complete it.
- Clear the local token on logout or expired API sessions.

## Verify

```bash
npm run build
php artisan test
```
