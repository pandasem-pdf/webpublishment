# Publish Seri Ilmu CMMS to a Domain (Single-File Guide)

This is the complete, one-file guide for deploying this Laravel CMMS publicly on an approved domain/hostname.
It is based on the project’s committed deployment assets (`Dockerfile`, `compose.yaml`, `docker/`, `scripts/`).

> **Status / honesty note:** Docker/PostgreSQL/Cloudflare were **not executed** in the original build environment. No real domain, DNS, or Cloudflare token is available here. Do **not** claim a live URL until you actually run and verify these steps. Replace every `<PLACEHOLDER>` with a real value.

---

## What you need

- A Linux host/VM with Docker + Docker Compose installed (publicly reachable from Cloudflare Tunnel connector, or running cloudflared).
- An approved public hostname containing the student ID (confirm ownership/cost/approval first). Example format only: `s75712-cmms.<lecturer-controlled-domain>`.
- A Cloudflare Zero Trust account (for Tunnel) or another approved reverse proxy/TLS provider.
- Strong secrets (DB password, demo password, Cloudflare token). Never commit them.

## 1. Get the code on the host

```bash
# Upload/clone this project to the host, then:
cd /path/to/CMNS_S75712
```

Files used by deployment:
- `Dockerfile` — PHP 8.4 + Apache image
- `compose.yaml` — PostgreSQL 18 + app (+ optional cloudflared profile)
- `docker/entrypoint.sh` — waits for DB, migrates, seeds only when empty, caches
- `docker/apache-vhost.conf`, `docker/php.ini`
- `scripts/backup.sh`, `scripts/restore.sh`

## 2. Create the production `.env`

```bash
cp .env.example .env
php artisan key:generate --show
# copy the printed base64:... value into .env as APP_KEY
```

Edit `.env` (minimum required):

```dotenv
APP_NAME="Seri Ilmu CMMS"
APP_ENV=local
APP_KEY=base64:<PASTE_GENERATED_KEY>
APP_DEBUG=true
APP_URL=http://localhost:8000
APP_TIMEZONE=Asia/Kuala_Lumpur

DB_CONNECTION=pgsql
DB_HOST=db
DB_PORT=5432
DB_DATABASE=seri_ilmu_cmms
DB_USERNAME=cmms
DB_PASSWORD=<STRONG_DB_PASSWORD>
DB_SSLMODE=prefer

# Demo/seed password (change before any public exposure)
CMMS_DEMO_PASSWORD=<STRONG_DEMO_PASSWORD>

# IMPORTANT: Docker container uses these (not APP_* above) for container runtime
CMMS_APP_ENV=production
CMMS_APP_DEBUG=false
CMMS_APP_URL=https://<APPROVED_STUDENT_HOSTNAME>
APP_PORT=8080
SEED_DEMO=true

# Cloudflare Tunnel token (set in host secret store; do not commit)
CLOUDFLARE_TUNNEL_TOKEN=
```

Notes:
- `CMMS_APP_ENV/DEBUG/URL` control the container (see `compose.yaml`). This prevents a local dev `.env` from making the container debug/publicly misconfigured.
- `SEED_DEMO=true` seeds only when the `users` table is empty. Existing crew data is not overwritten on restart.

## 3. Start the origin (Docker)

```bash
docker compose up -d --build
docker compose ps
docker compose logs -f app
curl -fsS http://127.0.0.1:8080/up
```

Expected:
- `db` healthy
- `app` healthy
- migrations complete
- demo seeded once (first run only)

Schema/constraint checks:

```bash
docker compose exec app php artisan migrate:status
docker compose exec db psql -U cmms -d seri_ilmu_cmms -c '\d+ work_orders'
docker compose exec db psql -U cmms -d seri_ilmu_cmms -c '\d+ spare_items'
docker compose exec db psql -U cmms -d seri_ilmu_cmms -c '\d+ maintenance_plans'
```

Expected DB protections include:
- `work_orders_one_active_per_plan` (partial unique index, active states)
- `spare_items_quantity_non_negative`, `spare_items_reorder_non_negative`
- `spare_movements_balance_non_negative`
- `meter_readings_hours_non_negative`
- `work_orders_completion_hours_non_negative`
- positive interval checks on maintenance plans

## 4. Publish to a real domain with HTTPS (Cloudflare Tunnel)

1. Confirm origin locally:
   ```bash
   curl -fsS http://127.0.0.1:8080/up
   ```
2. In Cloudflare Zero Trust dashboard, create a **named tunnel** for this host.
3. Add a **Public Hostname**:
   - Hostname: `<APPROVED_STUDENT_HOSTNAME>` (e.g. `s75712-cmms.<lecturer-controlled-domain>`)
   - Service: `http://127.0.0.1:8080`
   - If `cloudflared` runs inside the same Docker network, point to the app service (not localhost inside the cloudflared container).
4. Put the tunnel token in the host secret store / environment (never in git):
   ```bash
   export CLOUDFLARE_TUNNEL_TOKEN='<TOKEN_FROM_CLOUDFLARE>'
   docker compose --profile tunnel up -d
   ```
5. Set DNS/hostname as instructed by Cloudflare (normally CNAME to the tunnel; Cloudflare dashboard handles this for tunnel routes).

## 5. Verify the public site

From another device/network:

```bash
curl -I https://<APPROVED_STUDENT_HOSTNAME>/
curl -fsS https://<APPROVED_STUDENT_HOSTNAME>/up
```

Manual checks:
- Login as Chief Engineer (`chief@cmms.test` / your `CMMS_DEMO_PASSWORD`).
- Do one permitted action (e.g. open/create a work order).
- Confirm a forbidden action is rejected (e.g. Technician/Viewer cannot close/return work order by POST).
- Download a CSV report.
- Open `/help` and confirm it loads.

Record for submission (privately where needed):
- Public URL
- Final commit hash
- Deployment date
- How demo credentials were supplied (do not put real credentials in screenshots/git)

## 6. Backup and restore (before/after go-live)

```bash
./scripts/backup.sh
```

Backup goes to `backups/seri_ilmu_cmms_<UTC timestamp>.dump`. Copy it off-host.

Restore test (separate DB, never over live DB):

```bash
./scripts/restore.sh backups/seri_ilmu_cmms_<timestamp>.dump
```

Verify restored DB (default target is `seri_ilmu_cmms_restore_check`):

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

Do **not** run `docker compose down -v` on a live volume.

## 7. Security / ops checklist

- [ ] `APP_DEBUG=false` in container (`CMMS_APP_DEBUG=false`)
- [ ] Strong `APP_KEY`, DB password, demo password, tunnel token
- [ ] `.env` and tokens not committed
- [ ] HTTPS works; HTTP redirected/handled by Cloudflare as configured
- [ ] Demo data is synthetic only; change password before public exposure
- [ ] Backups copied off-host and restore tested
- [ ] Only trusted proxy ranges/addresses configured (`bootstrap/app.php` trusts loopback/private RFC1918 ranges)

## 8. If you only have this local machine (no Docker)

You can run locally for demo only:

```bash
composer install
cp .env.example .env
php artisan key:generate
# set DB_CONNECTION=sqlite and DB_DATABASE=/absolute/path/database/database.sqlite
touch database/database.sqlite
php artisan migrate:fresh --seed
php artisan serve --host=127.0.0.1 --port=8000
```

This is **not** a public domain deployment. Do not expose `php artisan serve` to the internet.

## 9. Limitations to report honestly

- Docker/PostgreSQL/Cloudflare may be unexecuted in your environment unless you actually ran them.
- No public hostname is valid until you configure a real approved domain and verify it.
- This is a teaching prototype, not a certified maritime maintenance system.
- Demo credentials/data are synthetic.