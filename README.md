# Seri Ilmu — Ship Computerized Maintenance Management System (CMMS)

A Laravel 13 application for the fictional training vessel **Seri Ilmu**. It covers the MNA4003
maintenance workflow: assets, calendar/running-hour/dual maintenance plans, work orders,
meter readings, spare stock, an audit trail, CSV registers and role-based access.

All vessel names, assets, intervals, users and records are synthetic teaching data.

## Demo accounts

| Role | Email | Password |
| --- | --- | --- |
| Chief Engineer | `chief@cmms.test` | `Password!234` (or `CMMS_DEMO_PASSWORD`) |
| Technician | `tech@cmms.test` | same |
| Viewer | `viewer@cmms.test` | same |

Change `CMMS_DEMO_PASSWORD` before exposing the application. The demo seeder creates 3 users,
10 assets, 8 plans (3 calendar, 3 hours, 2 dual), 6 work orders across the lifecycle and 6 spare
items with a reconciling opening/issue stock ledger.

## Maintenance rules

- **Calendar:** due on `last_completion_date + interval_days`, overdue after that date.
- **Hours:** due when the latest meter reading reaches `last_completion_hours + interval_hours`.
- **Dual:** due when **either** threshold is reached. The two checks are never combined with AND.
- **Missing data:** a missing baseline or meter reading produces **Incomplete**, not a value of zero.
- **Baselines:** opening or submitting work never advances a plan. Only a Chief Engineer closure
  advances the stored baseline, transactionally, from the recorded actual completion date/hours.
- **One active order per plan:** enforced by a PostgreSQL/SQLite partial unique index as well as
  the application service.
- **Stock:** issues are row-locked, reject insufficient or non-positive quantities, create a signed
  movement, and never allow a negative balance. Corrections are separate adjustment movements with
  a mandatory reason.
- **Visibility:** technicians see only work orders assigned to them on every register and related
  screen. Chiefs and viewers can read all orders; only the Chief Engineer can create, assign,
  return or close work orders and adjust stock.

## Technology

- PHP 8.4 / Laravel 13.43
- PostgreSQL 18 via Docker Compose (local tests use in-memory SQLite)
- Server-rendered Blade views and a hand-written CSS file; no Node build is required
- PHPUnit feature/unit tests, Laravel Pint formatting

Key code:

| Area | Location |
| --- | --- |
| Due calculation | `app/Services/MaintenanceDueCalculator.php` |
| Lifecycle and transactional closure | `app/Services/WorkOrderWorkflow.php` |
| Stock ledger | `app/Services/StockService.php` |
| Role policies | `app/Policies/` |
| Routes | `routes/web.php` |
| Schema | `database/migrations/` |
| Demo data | `database/seeders/CmmsDemoSeeder.php` |

## Local quick start (SQLite, no Docker)

```bash
cd assignment-ai
composer install
cp .env.example .env                 # if .env is absent
php artisan key:generate
# For a throw-away SQLite database:
DB_CONNECTION=sqlite DB_DATABASE=/tmp/cmms.sqlite php artisan migrate:fresh --seed
DB_CONNECTION=sqlite DB_DATABASE=/tmp/cmms.sqlite php artisan serve
```

Open <http://127.0.0.1:8000/login>. SQLite is used for tests and quick inspection only; the
assessed deployment uses PostgreSQL (see below).

## PostgreSQL with Docker Compose

1. Create a local `.env` from `.env.example` and set at least:

   ```dotenv
   APP_KEY=base64:...            # php artisan key:generate --show
   DB_PASSWORD=a-strong-local-password
   CMMS_DEMO_PASSWORD=a-strong-demo-password
   APP_PORT=8080                 # host port mapped to the app
   CMMS_APP_URL=http://localhost:8080
   ```

2. Start the stack:

   ```bash
   docker compose up -d --build
   docker compose ps
   ```

3. Open <http://localhost:8080>. The entrypoint waits for PostgreSQL, runs migrations, seeds demo
   data only when the `users` table is empty, then caches configuration/routes/views.

Useful checks:

```bash
docker compose logs -f app
docker compose exec app php artisan migrate:status
docker compose exec db psql -U cmms -d seri_ilmu_cmms -c '\dt'
```

`compose.yaml` uses `CMMS_APP_ENV`, `CMMS_APP_DEBUG` and `CMMS_APP_URL` for container settings so a
developer's local `.env` values do not silently switch the container to debug mode or the wrong URL.

## Tests and formatting

```bash
php artisan test --compact
vendor/bin/pint --format agent
```

At the time of writing the suite reports **55 passing tests / 205 assertions**. The test register
and requirement mapping are in `docs/TEST_REGISTER.md`.

## Documentation

The signed-in **Help** page (`/help`) is an interactive user manual: searchable, role-aware walkthroughs with real screenshots, a saved checklist, an image lightbox and a printable view.

- [`docs/DEPLOYMENT.md`](docs/DEPLOYMENT.md) — PostgreSQL/Docker deployment, Cloudflare Tunnel and
  student-hostname procedure, backup/restore and limitations.
- [`docs/AI_EVIDENCE.md`](docs/AI_EVIDENCE.md) — reusable skill, bounded AI roles, read-only MCP
  workflow and six decision records.
- [`docs/TEST_REGISTER.md`](docs/TEST_REGISTER.md) — test cases mapped to requirements.
- [`docs/REQUIREMENTS_TRACEABILITY.md`](docs/REQUIREMENTS_TRACEABILITY.md) — brief requirement to
  implementation/evidence mapping.

The reusable schedule-review skill is also committed at
`.agents/skills/cmms-schedule-review/SKILL.md` and `.claude/skills/cmms-schedule-review/SKILL.md`.

## Evidence status

- SQLite migrations, demo seed and 55 tests were executed successfully in this environment.
- Docker Compose, PostgreSQL and Cloudflare Tunnel files are provided, but the build environment
  did not have a Docker daemon, a PostgreSQL server, or Cloudflare/domain credentials. They are
  therefore documented as an **unexecuted deployment path**, not as a live deployment.
- No public hostname is claimed. Replace the placeholders in `docs/DEPLOYMENT.md` with the
  authorised student hostname before submission.

## Backup and restore

Scripts are provided in `scripts/backup.sh` and `scripts/restore.sh`. They write a custom-format
PostgreSQL dump and restore it into a **separate** database, never over the live one. See
`docs/DEPLOYMENT.md` for the procedure and verification queries.
