# JobTrack - API

Laravel + Sanctum backend for a job application tracker. A user adds
companies, tracks applications against them through a status pipeline
(wishlist, applied, interview, offer, rejected/accepted), and gets a
timeline entry every time something changes.

- Live app: https://job-tracker-web-fawn.vercel.app
- Frontend (React + Vite): [jelenProgramming/job-tracker-web](https://github.com/jelenProgramming/job-tracker-web)
- Stack: PHP 8.3, Laravel 13, Sanctum, SQLite locally / Postgres in production, Pest

The thing this repo actually cares about is authorization. Every mutating
or reading endpoint is scoped to the authenticated user through Laravel
Policies (`ApplicationPolicy`, `CompanyPolicy`) invoked with
`$this->authorize(...)` - there's no hand-rolled "does this belong to me"
check duplicated across controller methods. A full Pest suite exercises
that boundary directly: for every application and company endpoint, a
second user is spun up and asserted to get a 403, alongside the normal
happy-path coverage (registration, login, status-change timeline writes,
filtering, stats). Run it and see for yourself rather than taking the
README's word for it.

## What it shows

- Token auth with Laravel Sanctum (register / login / logout / me)
- Authorization via Laravel Policies, not inline ownership checks -
  `ApplicationPolicy` and `CompanyPolicy`, registered in `AppServiceProvider`
- Two relations: Company -> Applications, Application -> ApplicationEvents (timeline)
- Filtering and search on the index endpoint (status, company, free text)
- A status-change action that automatically writes a timeline event
- Timeline events can be edited and deleted, not just appended
- A funnel stats endpoint (count per status)
- Pest feature tests covering auth, the authorization boundary, status
  transitions, filtering, and stats

## Known limitation

`status` is a database enum (`wishlist`/`applied`/`interview`/`offer`/
`rejected`/`accepted`). That's fine for a fixed pipeline but inflexible if
custom stages are ever needed - a lookup table would be the next step, not
done here.

## Endpoints

Public: `POST /api/register`, `POST /api/login`

Authenticated (`Authorization: Bearer <token>`):

| Method | Path                                  | Purpose                              |
|--------|---------------------------------------|--------------------------------------|
| GET    | `/api/me`                             | Current user                         |
| POST   | `/api/logout`                         | Revoke token                         |
| GET    | `/api/stats`                          | Counts per status (funnel)           |
| GET    | `/api/companies`                      | List companies                       |
| POST   | `/api/companies`                      | Create company                       |
| PUT    | `/api/companies/{id}`                 | Update company                       |
| DELETE | `/api/companies/{id}`                 | Delete company                       |
| GET    | `/api/applications`                   | List + filter (`?status=`, `?company_id=`, `?search=`), `?sort=applied_date` or `position` (`-` for descending) |
| POST   | `/api/applications`                   | Create application                   |
| GET    | `/api/applications/export`            | Same list and params, as a CSV download |
| GET    | `/api/applications/{id}`              | One application + timeline           |
| PUT    | `/api/applications/{id}`              | Update application                   |
| PATCH  | `/api/applications/{id}/status`       | Change status (logs a timeline event)|
| POST   | `/api/applications/{id}/events`       | Add a timeline note                  |
| PATCH  | `/api/applications/{id}/events/{eventId}` | Edit a timeline note              |
| DELETE | `/api/applications/{id}/events/{eventId}` | Delete a timeline note            |
| DELETE | `/api/applications/{id}`              | Delete application                   |

## Run locally

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
php artisan serve            # http://127.0.0.1:8000
```

## Run the tests

```bash
php artisan test        # or ./vendor/bin/pest
```

`phpunit.xml` already points the test environment at an in-memory SQLite
database, so no local database setup is needed to run the suite.

## Deploy

With Docker (any host that builds a Dockerfile, e.g. Render): the image runs
migrations and then serves the app in-process through `router.php`
(the comment there says why not `artisan serve`); `start.sh` does the same on Railway. Set the
`DB_*` / `DB_URL` variables for Postgres.

### Railway

Push to its own GitHub repo, deploy on Railway (uses `nixpacks.toml`). Set
`APP_KEY` (`php artisan key:generate --show`), `APP_ENV=production`,
`APP_DEBUG=false`. Add a Railway Postgres for persistent data. Then point the
frontend's `VITE_API_URL` at the Railway URL.
