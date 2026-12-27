# AI assistance evidence

This document records how AI was used, what it was allowed to touch, the read-only MCP workflow,
and six substantive decisions. It is evidence of assistance and review, not a claim that an AI
approved the design.

## 1. Bounded AI roles

### Role A — implementation assistant (write-bounded to the project)

**Scope:** `assignment-ai/app`, `database`, `resources/views`, `routes`, `tests`, `Dockerfile`,
`compose.yaml`, `docker/`, `scripts/` and project documentation.

**Not permitted / not performed:** committing secrets, inventing a live deployment URL, changing
the approved due rules, weakening role checks to make tests pass, deleting unrelated user work.

**Output:** enums, migrations, models, services, policies, form requests, controllers, Blade views,
seed data, tests, Docker files and documentation.

**Verification expected of the human:** run the tests, inspect the diff, confirm the due-rule
interpretation, and decide whether the deployment path is acceptable for the assessment.

### Role B — independent read-only reviewer

**Scope:** read the repository and report findings only. It did not edit files, run migrations, or
change data.

**Brief given:** review the implementation against the brief for correctness, role leakage,
transactionality, missing-data behaviour, stock integrity, test coverage and honest deployment
claims. Rank findings by severity.

**Outcome:** the review identified, among other things:

- technician visibility leakage in report/asset/plan/dashboard related work orders;
- plan baselines still editable through the plan update path;
- spare creation/editing that bypassed the stock ledger;
- demo stock balances without opening movements;
- Docker settings that could inherit a developer's local `APP_ENV`/`APP_URL`;
- entrypoint reseeding on every restart;
- broad proxy trust;
- missing PostgreSQL CHECK constraints.

The implementation assistant then fixed those items and added regression tests. The fixes are
visible in `scopeVisibleTo` in `app/Models/WorkOrder.php`, the restricted plan update request and
controller, `StockService`-based opening stock, the seed opening receipts, `compose.yaml`,
`docker/entrypoint.sh`, `bootstrap/app.php`, the PostgreSQL-only constraints, and the new tests in
`WorkOrderWorkflowTest`, `StockControlTest` and `AssetAndPlanAuthorizationTest`.

## 2. Reusable skill

Path (committed in both agent layouts):

- `.agents/skills/cmms-schedule-review/SKILL.md`
- `.claude/skills/cmms-schedule-review/SKILL.md`

The skill fixes the approved schedule rules and a review checklist:

1. calendar due date = baseline date + interval days;
2. hours due at = baseline hours + interval hours;
3. due at equality, overdue after;
4. dual is OR, never AND;
5. missing baseline/reading is Incomplete, not zero;
6. only closure advances a baseline, from actual completion;
7. run the focused due and workflow tests;
8. report expected vs observed behaviour, uncertainty and one focused test suggestion.

Reuse command for an agent that supports skills: load `cmms-schedule-review` before reviewing any
due-calculation or baseline change. The same checklist can be applied manually if the agent does
not support skills.

## 3. Read-only MCP workflow

Laravel Boost was used through the MCP interface for read-only inspection.

| Call | Observed result | Why it is safe/read-only |
| --- | --- | --- |
| `laravel-boost.database-connections` | Listed the configured database connection names | Metadata only; no query or mutation |
| `laravel-boost.get-absolute-url` with route `login` | `http://localhost:8000/login` | URL resolution only; no request side effects |

No AI call was allowed to run an unconstrained write query against the application database. Schema
and code were inspected through files and the read-only MCP tools. Destructive operations such as
`migrate:fresh` were run deliberately by the human/agent in a throw-away local SQLite file, never
against a claimed production database.

If the local database is unavailable, the safe fallback is reading migrations/models and running
the test suite; do not substitute guessed schema details for observed ones.

## 4. Six substantive decision records

### D1. Compute due state; do not store it as mutable status

**Context:** a plan can become due because time passes or because a meter reading changes. A stored
`status` column would go stale without a scheduler and could disagree between screens.

**Options:** (a) store and update status on writes; (b) compute from baselines and the latest
reading on read; (c) use a database view.

**Decision:** compute in `MaintenanceDueCalculator` from immutable baselines, the latest meter
reading and the current time. Baselines are stored; the derived status is not.

**Evidence:** every screen and both due/work-order CSV paths call the same calculator. Boundary tests
cover equality, after-boundary, dual OR and missing data.

**Residual risk:** results depend on a correct latest meter reading and the app clock/timezone.

### D2. Enforce one active order per plan in the database, not only in the UI

**Context:** two requests could both pass an application `exists()` check and create duplicate
active orders.

**Options:** (a) UI-only check; (b) application transaction plus row lock; (c) application checks
plus a database uniqueness guarantee.

**Decision:** use a partial unique index
`work_orders_one_active_per_plan ON work_orders (plan_id) WHERE state IN ('open','in_progress','submitted')`,
and translate the unique violation into a validation message. The service also locks the plan row
and rechecks inside the transaction.

**Evidence:** `test_database_rejects_a_second_active_order_for_the_same_plan` and the duplicate
creation test. The index is valid for both SQLite and PostgreSQL.

**Residual risk:** the index is not exercised on PostgreSQL in this environment; it must be checked
on the Docker host.

### D3. Advance baselines only on closure, transactionally, from actual completion

**Context:** opening or submitting a job must not silently reset the maintenance clock. A failed
closure must not leave a half-updated baseline.

**Options:** (a) advance when work starts; (b) advance on submission; (c) advance only when the
Chief Engineer closes, using actual completion values.

**Decision:** (c). `WorkOrderWorkflow::close` locks the order and plan, validates completion values,
updates the relevant baseline(s), marks the order closed, approves the latest submission and writes
an audit event inside one database transaction.

**Evidence:** the full submit/return/resubmit/close test asserts the baseline is unchanged before
closure and changes once after; repeated close is rejected. Hours closure uses actual hours.

**Residual risk:** the completion date/hours are human-entered; validation rejects future dates,
values before the baseline or before order creation, and hours above the latest meter reading.

### D4. Preserve returned submissions in a separate table

**Context:** a returned job may be resubmitted with different evidence. Overwriting the original
would lose review history.

**Options:** (a) overwrite fields on the work order; (b) add a JSON history column; (c) create a
`work_order_submissions` row per submission.

**Decision:** (c). Each submit creates a submission snapshot; return records the reason and marks
the open submission returned; the next submit creates another row. Closure approves the latest
unapproved submission.

**Evidence:** the workflow test asserts two submission rows after one return and resubmission, with
only the approved one carrying an approval timestamp.

**Residual risk:** the UI exposes submission history but not a per-field diff between versions.

### D5. Make stock a locked, signed ledger; corrections are separate

**Context:** direct `quantity_on_hand` edits would hide who changed stock and why, and concurrent
issues could drive stock negative.

**Options:** (a) direct quantity edits; (b) issue rows only; (c) lock the spare row, validate
availability, update quantity and insert a signed movement in one transaction; use adjustments for
corrections.

**Decision:** (c). `StockService::issue` locks the work order and spare, rejects non-positive or
insufficient quantities and stores a negative movement with the resulting balance.
`StockService::adjust` records a separate signed correction with a mandatory reason. Spare
create/update forms no longer set stock directly; creation records opening stock through the
service.

**Evidence:** stock tests cover success, insufficient stock, non-in-progress jobs, role rejection,
corrections, opening stock and the edit-form bypass. The demo seed now includes opening receipts so
each spare's quantity equals the sum of its movements.

**Residual risk:** PostgreSQL row locking is the real concurrency guarantee and was not exercised
locally; the CHECK constraints and a concurrent-issue test should be run on Docker.

### D6. Scope technician reads everywhere and make baselines immutable through plan edits

**Context:** hiding another technician's order on the register is insufficient if the same order
appears in a CSV, on an asset page, a plan page or the dashboard. Similarly, a Chief Engineer could
otherwise rewrite a baseline through the plan form and bypass closure history.

**Options:** (a) policy checks on the show route only; (b) filter every related query; (c) give
technicians a separate database view.

**Decision:** (b) plus (c) in spirit: a `visibleTo(User)` scope on `WorkOrder` is applied to the
work-order register/CSV and every related eager load. Plan updates exclude baselines from validated
input and the controller preserves the existing values; only closure changes them.

**Evidence:** `test_technician_only_sees_their_own_orders_in_related_screens` checks CSV, asset,
plan and dashboard output. `test_plan_update_cannot_change_the_closure_baseline` checks a crafted
update request cannot move the baseline.

**Residual risk:** a future screen that loads work orders without the scope could reintroduce
leakage; the review checklist and this test are the guard.

## 5. What AI did not decide

- The final due-rule interpretation and acceptance criteria come from the brief/manual, not from a
  model.
- The human must approve the schema, demo narrative, deployment choice and any public exposure.
- No AI output is treated as proof that PostgreSQL, Docker or Cloudflare works. Only observed
  command results count, and the unexecuted items are disclosed in `docs/DEPLOYMENT.md`.
