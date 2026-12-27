---
name: cmms-schedule-review
description: Review ship CMMS calendar, running-hour and dual-trigger due logic after a schedule change. Use when evaluating a maintenance plan, a due calculation, a baseline update, or a boundary test.
---

# CMMS schedule review

Review the due calculation without changing the approved teaching rules.

1. Read the approved date and hours rules:
   - `calendar_due_date = last_completion_date + interval_days`
   - `hours_due_at = last_completion_hours + interval_hours`
   - calendar due when `today >= calendar_due_date`
   - hours due when `current_hours >= hours_due_at`
   - dual due when `calendar_due OR hours_due` (never AND).
2. Inspect `app/Services/MaintenanceDueCalculator.php` and the plan/work-order services that read or write baselines.
3. Check equality at both boundaries. A reached threshold is **Due**; a passed threshold is **Overdue**.
4. Check a dual plan reached through date only, through hours only, and through both. It must be counted once.
5. Check missing baselines and missing meter readings. Missing data must produce **Incomplete**, not zero.
6. Check that opening or submitting work does not move the baseline, and that only closure updates it from actual completion values.
7. Run the focused tests:
   `php artisan test --compact --filter=MaintenanceDueCalculatorTest`
   and, when closure is involved:
   `php artisan test --compact --filter=WorkOrderWorkflowTest`
8. Report expected and observed behaviour, edge cases, remaining uncertainty and one focused test suggestion. Do not change scope without student review.
