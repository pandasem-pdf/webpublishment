# Test register

Run:

```bash
php artisan test --compact
```

Latest observed result in this environment: **55 passed, 205 assertions**. Tests use the
in-memory SQLite connection configured in `phpunit.xml`; the PostgreSQL-only CHECK constraints
are not exercised locally because no PostgreSQL server was available. This limitation is also
recorded in `docs/DEPLOYMENT.md`.

## 1. Due-calculation boundaries

| Test | Requirement proved |
| --- | --- |
| `MaintenanceDueCalculatorTest::test_calendar_plan_is_not_due_before_due_date` | Calendar plan is not premature. |
| `MaintenanceDueCalculatorTest::test_calendar_plan_is_due_at_the_date_boundary` | Due at exact equality. |
| `MaintenanceDueCalculatorTest::test_calendar_plan_is_overdue_one_day_after_boundary` | Overdue only after the boundary. |
| `MaintenanceDueCalculatorTest::test_hours_plan_boundaries_at_1449_1450_and_1451` | Hours plan checks immediately below, at and above the threshold. |
| `MaintenanceDueCalculatorTest::test_dual_plan_is_due_when_hours_threshold_reached_before_date` | Dual OR: hours alone triggers. |
| `MaintenanceDueCalculatorTest::test_dual_plan_is_due_when_date_threshold_reached_before_hours` | Dual OR: calendar alone triggers. |
| `MaintenanceDueCalculatorTest::test_dual_plan_is_due_once_when_both_thresholds_reached` | Dual plan is counted once, not twice. |
| `MaintenanceDueCalculatorTest::test_dual_plan_keeps_known_calendar_due_when_meter_reading_missing` | Missing hours data does not erase a known calendar due. |
| `MaintenanceDueCalculatorTest::test_missing_hours_baseline_is_incomplete_not_zero` | Missing baseline is Incomplete, not zero. |
| `MaintenanceDueCalculatorTest::test_missing_meter_reading_makes_hours_check_incomplete` | Missing meter reading is Incomplete, not zero. |

## 2. Work-order lifecycle and transactional baselines

| Test | Requirement proved |
| --- | --- |
| `WorkOrderWorkflowTest::test_chief_engineer_can_open_a_work_order_and_duplicate_is_rejected` | Creation works and a second active order is rejected. |
| `WorkOrderWorkflowTest::test_database_rejects_a_second_active_order_for_the_same_plan` | Partial unique index enforces one active order per plan at database level. |
| `WorkOrderWorkflowTest::test_complete_workflow_submit_return_resubmit_and_close_updates_baseline_once` | Full Open → In progress → Submitted → returned → resubmitted → Closed path; baseline advances once from actual completion. |
| `WorkOrderWorkflowTest::test_hours_plan_closure_advances_hours_baseline_from_actual_completion` | Hours baseline advances from recorded actual hours, not nominal interval. |
| `WorkOrderWorkflowTest::test_open_order_cannot_jump_directly_to_closed` | Invalid state transitions are rejected. |
| `WorkOrderWorkflowTest::test_submission_requires_completion_evidence` | Evidence is mandatory. |
| `WorkOrderWorkflowTest::test_completion_date_cannot_predate_the_plan_baseline` | Completion date cannot be earlier than the stored baseline. |
| `WorkOrderWorkflowTest::test_completion_date_cannot_predate_the_work_order_creation` | Completion date cannot be earlier than order creation. |
| `AssetAndPlanAuthorizationTest::test_plan_update_cannot_change_the_closure_baseline` | Baselines cannot be edited through the plan form; only closure advances them. |

## 3. Role enforcement (server-side, including direct requests)

| Test | Requirement proved |
| --- | --- |
| `AuthenticationTest::test_guest_is_redirected_to_login` | Guests cannot reach the dashboard. |
| `AuthenticationTest::test_login_screen_is_available` | Login page renders. |
| `AuthenticationTest::test_active_user_can_login_and_logout` | Valid session lifecycle. |
| `AuthenticationTest::test_invalid_password_is_rejected` | Invalid credentials rejected. |
| `AuthenticationTest::test_inactive_account_cannot_login` | Disabled accounts rejected. |
| `AssetAndPlanAuthorizationTest::test_viewer_cannot_create_asset_even_with_valid_payload` | Viewer direct POST is forbidden even with a valid payload. |
| `AssetAndPlanAuthorizationTest::test_technician_cannot_create_maintenance_plan` | Technician cannot create plans. |
| `AssetAndPlanAuthorizationTest::test_viewer_cannot_access_audit_trail` | Audit trail is Chief Engineer only. |
| `WorkOrderWorkflowTest::test_technician_cannot_close_a_submitted_order` | Technician cannot approve closure. |
| `WorkOrderWorkflowTest::test_viewer_cannot_call_state_change_endpoint_directly` | Viewer cannot force closure by direct POST. |
| `WorkOrderWorkflowTest::test_unassigned_technician_cannot_start_another_technicians_order` | Assignment ownership is enforced. |
| `WorkOrderWorkflowTest::test_technician_only_sees_their_own_orders_in_related_screens` | Technicians do not see another technician's orders in CSV, asset, plan or dashboard views. |
| `PageAccessTest::test_technician_only_sees_assigned_work_orders_in_register` | Work-order register is scoped for technicians. |
| `MeterReadingTest::test_viewer_cannot_record_meter_reading` | Viewer cannot mutate meter data. |
| `StockControlTest::test_viewer_cannot_issue_stock` | Viewer cannot issue stock. |
| `StockControlTest::test_adjustment_requires_reason_and_chief_role` | Only Chief Engineer can adjust stock and a reason is required. |

## 4. Invalid input and data integrity

| Test | Requirement proved |
| --- | --- |
| `AssetAndPlanAuthorizationTest::test_active_calendar_plan_requires_baseline_date` | Active calendar plan needs a verified baseline. |
| `AssetAndPlanAuthorizationTest::test_hours_plan_requires_metered_asset_and_baseline` | Hours plan needs a metered asset and hours baseline. |
| `AssetAndPlanAuthorizationTest::test_chief_engineer_can_create_asset` | Valid asset creation stores the metered flag. |
| `AssetAndPlanAuthorizationTest::test_chief_engineer_can_create_valid_calendar_plan` | Valid plan creation and audit event. |
| `MeterReadingTest::test_decreasing_reading_is_rejected_and_not_stored` | Meter readings cannot move backwards. |
| `MeterReadingTest::test_equal_reading_is_accepted` | Equal reading is valid (idempotent running-hour record). |
| `MeterReadingTest::test_reading_cannot_be_backdated_before_previous_reading` | Back-dated readings are rejected. |
| `WorkOrderWorkflowTest::test_submission_requires_completion_evidence` | Empty evidence fails validation. |

## 5. Spare stock and traceability

| Test | Requirement proved |
| --- | --- |
| `StockControlTest::test_issue_reduces_stock_and_creates_one_signed_movement` | One issue reduces stock and writes one signed movement with balance. |
| `StockControlTest::test_insufficient_stock_is_rejected_without_negative_balance` | Insufficient stock rejected; no movement or negative balance. |
| `StockControlTest::test_spare_can_only_be_issued_to_in_progress_work_order` | Issues are tied to an in-progress job. |
| `StockControlTest::test_chief_engineer_adjustment_creates_traceable_movement` | Corrections are separate, signed and traceable. |
| `StockControlTest::test_new_spare_records_an_opening_stock_movement` | Opening stock is a movement, not an untraceable edit. |
| `StockControlTest::test_spare_update_cannot_overwrite_stock_quantity` | Edit form cannot bypass the stock ledger. |

## 6. Registers, reporting, persistence and recovery-adjacent checks

| Test | Requirement proved |
| --- | --- |
| `DashboardAndReportsTest::test_dashboard_counts_due_and_overdue_once_per_plan` | Dashboard aggregates plans once each. |
| `DashboardAndReportsTest::test_due_register_csv_uses_authoritative_due_calculation` | CSV uses the same due service and is Excel-safe. |
| `DashboardAndReportsTest::test_work_order_and_stock_csv_exports_are_available_to_viewer` | Read-only CSV exports work for viewers. |
| `DashboardAndReportsTest::test_reports_page_renders` | Reports page renders. |
| `PageAccessTest::test_authenticated_roles_can_open_read_only_pages` | All roles can open assets, plans, work orders, spares and reports. |
| `ExampleTest::test_guest_is_redirected_from_the_application_root` | Root route is authenticated. |
| `Unit\ExampleTest::test_that_true_is_true` | Unit test harness executes. |

## Manual PostgreSQL checks still required

These cannot be automated with SQLite and must be run on a Docker/PostgreSQL host before
submission if possible:

1. `spare_items_quantity_non_negative`, `spare_items_reorder_non_negative`,
   `spare_movements_balance_non_negative`, `meter_readings_hours_non_negative`,
   `work_orders_completion_hours_non_negative` and the plan interval CHECK constraints exist.
2. `work_orders_one_active_per_plan` exists as a partial unique index.
3. Two concurrent work-order creations for the same plan produce one row and one handled
   validation response.
4. A backup/restore into `seri_ilmu_cmms_restore_check` preserves users, plans, closed orders,
   baselines and stock movements (see `docs/DEPLOYMENT.md`).
