# Architecture

```text
Browser
  |
  | Inertia pages + Axios
  v
Frontend app :8001
  |
  | REST / JSON + Bearer token
  v
Backend API :8000
  |
  | Eloquent models + migrations
  v
SQLite database
```

## Backend Responsibilities

- Authenticate users and issue JWT tokens.
- Validate input through Form Request classes.
- Scope all task queries through the authenticated user.
- Return consistent JSON resources for task lists and dashboard metrics.
- Enforce domain rules such as blocking edits on completed tasks.

## Frontend Responsibilities

- Render login, dashboard and task list workflows.
- Store the current token in `sessionStorage` so closing the tab ends the demo session.
- Attach the bearer token to every API call.
- Keep filters reflected in API query parameters.
- Clear session state on logout or invalid API responses.

## Review Path

1. Start the backend and frontend.
2. Log in with the seeded demo user.
3. Review dashboard metrics.
4. Create an item and filter the queue by status, priority and search.
5. Advance an open item through the workflow, then try editing a completed task through the API to see the `409 Conflict` rule.
