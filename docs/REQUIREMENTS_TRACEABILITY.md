# Requirements traceability

| Brief requirement | Implementation | Evidence |
| --- | --- | --- |
| Fictional vessel with 10 assets | `CmmsDemoSeeder` A01–A10 | `php artisan migrate:fresh --seed` count check; README |
| 8 plans: 3 calendar, 3 hours, 2 dual | `CmmsDemoSeeder` CAL-01..03, HRS-01..03, DUAL-01..02 | Demo seed count and dashboard |
| 6 work orders across lifecycle states | WO-DEMO-001..006 (closed, submitted, in progress, open) | Seeder; work-order register |
| 6 spare items | SP-001..006 | Seeder; stock register |
| Role-based access for Chief, Technician, Viewer | `app/Enums/Role.php`, policies, `role:chief_engineer` middleware | Permission tests; `PageAccessTest` |
| Server-side enforcement for direct requests | Policies plus `Gate::authorize` in controllers and Form Requests | Viewer/technician direct-POST tests |
| Lifecycle Open → In progress → Submitted → Closed | `WorkOrderWorkflow` | Full workflow test; invalid-transition test |
| Closure advances baselines transactionally from actual completion | `WorkOrderWorkflow::close` (`DB::transaction`, locks) | Closure tests; immutable-baseline test |
| Calendar due at equality, overdue after | `MaintenanceDueCalculator` | Boundary tests |
| Hours due at equality | `MaintenanceDueCalculator` | 1449/1450/1451 test |
| Dual is OR, never AND | `MaintenanceDueCalculator` | Date-only, hours-only and both-reached tests |
| Missing data is Incomplete, never zero | `MaintenanceDueCalculator` | Missing baseline/reading tests |
| One active work order per plan under concurrency | Partial unique index plus transaction/lock | Database duplicate test; draft PostgreSQL closure |
| Traceable stock issues, row-locked, reject insufficient/negative stock | `StockService::issue` and movement ledger | Stock tests; PostgreSQL CHECK constraints |
| Corrections are separate traceable actions | `StockService::adjust` with mandatory reason | Adjustment tests |
| Audit trail without secrets | `AuditLogger` and `audit_events` | Audit actions asserted in tests; audit view |
| Reproducible PostgreSQL migrations/seed data | `database/migrations`, `CmmsDemoSeeder`, Docker entrypoint | SQLite run here; PostgreSQL steps in deployment doc |
| Docker/PostgreSQL deployment | `Dockerfile`, `compose.yaml`, `docker/` | Files supplied; not executed here (disclosed) |
| Cloudflare Tunnel/student-ID hostname | `compose.yaml` tunnel profile; `docs/DEPLOYMENT.md` | Procedure documented; not deployed (disclosed) |
| Backup/restore evidence | `scripts/backup.sh`, `scripts/restore.sh` | Procedure and verification queries documented; not executed here |
| At least 15 meaningful tests | 55 tests / 205 assertions | `docs/TEST_REGISTER.md`; `php artisan test --compact` |
| Reusable skill | `.agents/skills/cmms-schedule-review/SKILL.md` | Skill content and checklist |
| Two bounded AI roles | Implementation assistant and read-only reviewer | `docs/AI_EVIDENCE.md` |
| Read-only MCP workflow | Laravel Boost connection/URL calls | `docs/AI_EVIDENCE.md` |
| Six substantive AI decision records | D1–D6 | `docs/AI_EVIDENCE.md` |
| Honest limitations | Docker/PostgreSQL/Cloudflare not executed here | README and deployment doc |

## Deferred / manual verification

The assessor should run these on a host with Docker before treating the deployment as proven:

1. `docker compose up -d --build` and inspect container health.
2. Confirm the PostgreSQL partial index and CHECK constraints.
3. Run a two-client concurrent create for one plan.
4. Create a backup, restore into a separate database and compare counts/baselines/stock.
5. Publish through Cloudflare Tunnel at the confirmed student hostname and test from a second
   network, including a rejected action.
