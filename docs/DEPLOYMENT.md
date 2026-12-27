# Deployment, tunnel and recovery

## Current evidence status

- The application was migrated, seeded and tested locally with SQLite.
- Docker/PostgreSQL configuration is committed but **was not executed** in the build environment
  because no Docker daemon or PostgreSQL server was available.
- No Cloudflare account, tunnel token, domain or DNS access was available. The public hostname
  section is therefore a repeatable procedure and an **unexecuted deployment path**, not a claim
  that a live site exists.
- Do not submit an invented URL. Replace every `<...>` placeholder with values confirmed by the
  lecturer or domain owner.

## 1. Origin deployment with Docker Compose

Files:

- `Dockerfile` — PHP 8.4 + Apache, `pdo_pgsql`, OPcache, health check on `/up`
- `compose.yaml` — PostgreSQL 18, application, optional Cloudflare Tunnel profile
- `docker/entrypoint.sh` — waits for PostgreSQL, migrates, seeds only an empty database, caches
- `docker/apache-vhost.conf`, `docker/php.ini`
- `scripts/backup.sh`, `scripts/restore.sh`

### Prepare the host

```bash
cd assignment-ai
cp .env.example .env
php artisan key:generate --show      # copy the base64:... value into .env
```

Edit `.env`:

```dotenv
APP_KEY=base64:...
DB_PASSWORD=<strong database password>
CMMS_DEMO_PASSWORD=<strong demo password>

# Docker-specific values used by compose.yaml
CMMS_APP_ENV=production
CMMS_APP_DEBUG=false
CMMS_APP_URL=https://<student-hostname>
APP_PORT=8080
SEED_DEMO=true
```

Keep `.env` out of source control. Supply production secrets through the host's secret mechanism
where possible. The demo password is only for marking accounts.

### Start and verify

```bash
docker compose up -d --build
docker compose ps
docker compose logs -f app
curl -fsS http://localhost:8080/up
```

Expected state: the `db` health check passes, the `app` container is healthy, migrations complete,
and demo data is seeded once. On later restarts the entrypoint detects existing users and skips
seeding so crew-created records are not overwritten.

Check the schema:

```bash
docker compose exec app php artisan migrate:status
docker compose exec db psql -U cmms -d seri_ilmu_cmms -c '\d+ work_orders'
docker compose exec db psql -U cmms -d seri_ilmu_cmms -c '\d+ spare_items'
docker compose exec db psql -U cmms -d seri_ilmu_cmms -c '\d+ maintenance_plans'
```

Expected PostgreSQL objects include:

- `work_orders_one_active_per_plan` — partial unique index over `state IN ('open','in_progress','submitted')`
- `spare_items_quantity_non_negative`, `spare_items_reorder_non_negative`
- `spare_movements_balance_non_negative`
- `meter_readings_hours_non_negative`
- `work_orders_completion_hours_non_negative`
- `maintenance_plans_interval_days_positive`, `maintenance_plans_interval_hours_positive`

Run the tests inside the app image if desired:

```bash
docker compose exec app php artisan test --compact
```

The image is built without development dependencies, so run the suite on the host or in a separate
development container if PHPUnit is unavailable in the production image.

## 2. Public HTTPS with Cloudflare Tunnel and the student hostname

The brief requires an authorised hostname containing the student ID. Use a lecturer-managed
subdomain if one is offered; do not buy or claim a domain without confirming ownership and cost.

Candidate format for this student (replace with the approved name):

```text
s75712-cmms.<lecturer-controlled-domain>
```

Example only: `s75712-cmms.cmms.example.org`. Availability and ownership have **not** been checked.
Use lowercase consistently.

### Procedure

1. Confirm the origin works locally:

   ```bash
   curl -fsS http://127.0.0.1:8080/up
   ```

2. In the Cloudflare dashboard, create a named Tunnel for the origin host. The origin service is
   the Docker-published app port, e.g. `http://127.0.0.1:8080` on the Docker host.
3. Add a public hostname route:

   - Hostname: `s75712-cmms.<lecturer-controlled-domain>`
   - Service: `http://127.0.0.1:8080` (or the internal Docker service address if cloudflared runs
     inside the same compose network)

4. Store the tunnel token outside the repository and start the optional profile:

   ```bash
   export CLOUDFLARE_TUNNEL_TOKEN='<token from the host secret store>'
   docker compose --profile tunnel up -d
   ```

   If cloudflared runs as a separate service, use the compose `tunnel` service as a template but
   point its `command`/service route at the app container, not at `localhost` inside its own
   container.

5. Verify from a second device or network:

   ```bash
   curl -I https://s75712-cmms.<lecturer-controlled-domain>/
   ```

   Then test:
   - login as Chief Engineer;
   - a permitted action (for example open a work order);
   - a rejected action (for example POST to close an order as Technician or Viewer);
   - the `/up` health endpoint and a CSV report.

6. Record in the final report: public URL, final commit hash, deployment date, and how marking
   credentials were supplied privately. Do not put real credentials in screenshots or Git.

### Proxy trust

`bootstrap/app.php` trusts only loopback and private IPv4 ranges (`127.0.0.1`, `10/8`, `172.16/12`,
`192.168/16`) rather than every proxy. Cloudflare Tunnel traffic arrives from the local/private
connector network; if a different reverse proxy topology is used, add only its exact address.

### Cost control

Record expected domain, hosting, database and AI costs before choosing a provider. Use the
lecturer-approved spending limit, enable provider alerts where available, and stop unused services.
A tunnel does not make the application highly available; keep the tested local submission and this
document as recovery evidence.

## 3. Backup and verified restore

Scripts use PostgreSQL custom-format dumps and never restore over the live database.

### Backup

```bash
cd assignment-ai
./scripts/backup.sh
```

The dump is written to `backups/seri_ilmu_cmms_<UTC timestamp>.dump`. Copy it off the Docker host;
a dump on the same failing disk is not a backup.

### Restore verification into a separate database

```bash
./scripts/restore.sh backups/seri_ilmu_cmms_<timestamp>.dump
```

The default target is `seri_ilmu_cmms_restore_check`. The script refuses to target the live
database name. Then verify:

```bash
docker compose exec db psql -U cmms -d seri_ilmu_cmms_restore_check -c "
  SELECT COUNT(*) AS users FROM users;
  SELECT COUNT(*) AS plans FROM maintenance_plans;
  SELECT COUNT(*) AS orders FROM work_orders;
  SELECT COUNT(*) AS movements FROM spare_movements;
  SELECT reference, state, actual_completion_date, actual_completion_hours
    FROM work_orders ORDER BY reference;
  SELECT code, last_completion_date, last_completion_hours
    FROM maintenance_plans ORDER BY code;
  SELECT s.code, s.quantity_on_hand,
         COALESCE(SUM(m.quantity), 0) AS ledger_quantity
    FROM spare_items s LEFT JOIN spare_movements m ON m.spare_item_id = s.id
   GROUP BY s.id, s.code, s.quantity_on_hand ORDER BY s.code;
"
```

Acceptance checks:

- users, assets, plans, orders, movements match the source;
- a closed order still has its approved timestamp and completion values;
- plan baselines equal the source values;
- each spare's `quantity_on_hand` equals the sum of its signed movements;
- a temporary app instance pointed at the restore database can log in and render the dashboard.

Do **not** use `docker compose down -v` on a live volume to simulate a fresh start. Use a separate
project name, directory or database for clean-install tests.

## 4. Known limitations to disclose

- Docker/PostgreSQL migration, the partial index and CHECK constraints were not executed in this
  environment; only SQLite was exercised here.
- Cloudflare Tunnel and the public hostname were not deployed; no credentials or domain were
  available.
- The application is a teaching prototype, not a certified maritime maintenance system.
- Demo data and passwords are synthetic and must be replaced before any public exposure.
