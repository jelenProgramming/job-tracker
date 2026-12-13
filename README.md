# JobTrack - API

Laravel + Sanctum backend for a job application tracker. You add companies,
track applications against them through a status pipeline
(wishlist, applied, interview, offer, rejected/accepted), and every change
lands on a timeline for that application.

- Live app: https://job-tracker-web-fawn.vercel.app
- Frontend (React + Vite): [jelenProgramming/job-tracker-web](https://github.com/jelenProgramming/job-tracker-web)

## Stack

PHP 8.3, Laravel 13, Laravel Sanctum (token auth), SQLite locally / Postgres
in production, Pest for tests.

## What it does

- Register / login / logout with Sanctum tokens
- Companies and applications, both scoped to the logged in user
- Ownership is checked with Laravel Policies (`ApplicationPolicy`, `CompanyPolicy`),
  so another user's records always answer with a 403
- Filtering and search on the application list (status, company, free text)
- Changing the status writes a timeline entry automatically; notes on the timeline
  can be added, edited and deleted
- A stats endpoint with the count per status (the funnel on the frontend)

`status` is a database enum. That's fine for a fixed pipeline, but adding a
custom stage would need a migration.

## Endpoints

Public: `POST /api/register`, `POST /api/login`

Authenticated (`Authorization: Bearer <token>`):

| Method | Path                                      | Purpose                                                |
|--------|-------------------------------------------|--------------------------------------------------------|
| GET    | `/api/me`                                 | Current user                                           |
| POST   | `/api/logout`                             | Revoke the current token                               |
| GET    | `/api/stats`                              | Counts per status (funnel)                             |
| GET    | `/api/companies`                          | List companies                                         |
| POST   | `/api/companies`                          | Create company                                         |
| PUT    | `/api/companies/{id}`                     | Update company                                         |
| DELETE | `/api/companies/{id}`                     | Delete company (and its applications)                  |
| GET    | `/api/applications`                       | List + filter (`?status=`, `?company_id=`, `?search=`) |
| POST   | `/api/applications`                       | Create application                                     |
| GET    | `/api/applications/{id}`                  | One application + timeline                             |
| PUT    | `/api/applications/{id}`                  | Update application                                     |
| PATCH  | `/api/applications/{id}/status`           | Change status (logs a timeline event)                  |
| POST   | `/api/applications/{id}/events`           | Add a timeline note                                    |
| PATCH  | `/api/applications/{id}/events/{eventId}` | Edit a timeline note                                   |
| DELETE | `/api/applications/{id}/events/{eventId}` | Delete a timeline note                                 |
| DELETE | `/api/applications/{id}`                  | Delete application                                     |

## Run locally

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
php artisan serve            # http://127.0.0.1:8000
```

Then start the [frontend](https://github.com/jelenProgramming/job-tracker-web)
with `VITE_API_URL=http://127.0.0.1:8000`.

## Tests

```bash
php artisan test
```

Feature tests cover auth, CRUD for companies and applications, the timeline,
and the ownership checks (a second user tries every endpoint and gets a 403).
`phpunit.xml` uses an in-memory SQLite database, so no setup is needed.

## Deploy

The `Dockerfile` builds a production image and serves the app with PHP's
built-in server through `router.php` (the comment in that file says why not
`artisan serve`). Set `APP_KEY` (`php artisan key:generate --show`) and the
database variables (`DB_CONNECTION`, `DB_URL`) on the host. The frontend's
`VITE_API_URL` has to point at the deployed API, and the frontend's origin has
to be in `config/cors.php`.
