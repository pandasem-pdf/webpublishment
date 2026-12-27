<?php

namespace Database\Seeders;

use App\Enums\AssetStatus;
use App\Enums\Criticality;
use App\Enums\Role;
use App\Enums\SpareMovementType;
use App\Enums\TriggerType;
use App\Enums\WorkOrderState;
use App\Models\Asset;
use App\Models\AuditEvent;
use App\Models\MaintenancePlan;
use App\Models\MeterReading;
use App\Models\SpareItem;
use App\Models\SpareMovement;
use App\Models\User;
use App\Models\Vessel;
use App\Models\WorkOrder;
use App\Models\WorkOrderSubmission;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

class CmmsDemoSeeder extends Seeder
{
    public function run(): void
    {
        $today = CarbonImmutable::now(config('app.timezone'))->startOfDay();
        $day = fn (int $offset): CarbonImmutable => $today->addDays($offset);
        $demoPassword = env('CMMS_DEMO_PASSWORD', 'Password!234');

        $chief = User::query()->updateOrCreate(
            ['email' => 'chief@cmms.test'],
            ['name' => 'Chief Engineer Aminah', 'role' => Role::ChiefEngineer, 'is_active' => true, 'password' => $demoPassword],
        );
        $technician = User::query()->updateOrCreate(
            ['email' => 'tech@cmms.test'],
            ['name' => 'Technician Daniel', 'role' => Role::Technician, 'is_active' => true, 'password' => $demoPassword],
        );
        User::query()->updateOrCreate(
            ['email' => 'viewer@cmms.test'],
            ['name' => 'Viewer Captain Lim', 'role' => Role::Viewer, 'is_active' => true, 'password' => $demoPassword],
        );

        $vessel = Vessel::query()->updateOrCreate(
            ['code' => 'TV-SI'],
            [
                'name' => 'Training Vessel Seri Ilmu',
                'description' => 'Fictional training vessel for the MNA4003 Ship CMMS. Machinery, intervals and records are synthetic teaching data.',
                'timezone' => config('app.timezone'),
            ],
        );

        $assetDefinitions = [
            ['A01', 'Port main engine', 'Propulsion', 'Engine room · port side', Criticality::Critical, true],
            ['A02', 'Starboard main engine', 'Propulsion', 'Engine room · starboard side', Criticality::Critical, true],
            ['A03', 'Port gearbox', 'Transmission', 'Engine room · port side', Criticality::High, true],
            ['A04', 'Starboard gearbox', 'Transmission', 'Engine room · starboard side', Criticality::High, true],
            ['A05', 'Generator set', 'Electrical power', 'Auxiliary machinery space', Criticality::Critical, true],
            ['A06', 'Bilge pump', 'Bilge system', 'Pump room', Criticality::High, false],
            ['A07', 'Fire pump', 'Fire main', 'Fire station', Criticality::Critical, false],
            ['A08', 'Steering hydraulic unit', 'Steering', 'Steering gear room', Criticality::Critical, false],
            ['A09', 'Sea-water cooling pump', 'Cooling', 'Engine room', Criticality::High, true],
            ['A10', 'Air compressor', 'Compressed air', 'Auxiliary machinery space', Criticality::Medium, true],
        ];

        $assets = [];
        foreach ($assetDefinitions as [$code, $name, $subsystem, $location, $criticality, $metered]) {
            $assets[$code] = Asset::query()->updateOrCreate(
                ['code' => $code],
                [
                    'vessel_id' => $vessel->getKey(),
                    'name' => $name,
                    'subsystem' => $subsystem,
                    'location' => $location,
                    'criticality' => $criticality,
                    'service_status' => AssetStatus::InService,
                    'uses_running_hours' => $metered,
                    'notes' => 'Synthetic asset record; identifiers and intervals are teaching examples only.',
                ],
            );
        }

        $readings = [
            'A01' => 1449,
            'A02' => 2100,
            'A03' => 5000,
            'A04' => 900,
            'A05' => 3500,
            'A09' => 2000,
            'A10' => 1050,
        ];

        foreach ($readings as $assetCode => $hours) {
            MeterReading::query()->updateOrCreate(
                [
                    'asset_id' => $assets[$assetCode]->getKey(),
                    'recorded_at' => $day(-2)->setTime(8, 0),
                ],
                [
                    'hours' => $hours,
                    'recorded_by' => $chief->getKey(),
                    'notes' => 'Synthetic demonstration meter reading.',
                ],
            );
        }

        $planDefinitions = [
            ['CAL-01', 'A06', 'Inspect bilge pump suction strainer and verify discharge', TriggerType::Calendar, 30, null, $day(-29)->toDateString(), null],
            ['CAL-02', 'A07', 'Test fire pump pressure and inspect couplings', TriggerType::Calendar, 90, null, $day(-90)->toDateString(), null],
            ['CAL-03', 'A08', 'Inspect steering hydraulic fluid and actuator seals', TriggerType::Calendar, 180, null, $day(-200)->toDateString(), null],
            ['HRS-01', 'A01', 'Change port main engine lubricating oil filters', TriggerType::Hours, null, 250, null, 1200],
            ['HRS-02', 'A05', 'Service generator set fuel system', TriggerType::Hours, null, 500, null, 3000],
            ['HRS-03', 'A10', 'Renew air compressor intake filter', TriggerType::Hours, null, 200, null, 800],
            ['DUAL-01', 'A02', 'Inspect starboard main engine cooling circuit', TriggerType::Dual, 60, 300, $day(-60)->toDateString(), 2000],
            ['DUAL-02', 'A09', 'Overhaul sea-water cooling pump impeller', TriggerType::Dual, 90, 500, $day(-30)->toDateString(), 1500],
        ];

        $plans = [];
        foreach ($planDefinitions as [$code, $assetCode, $task, $trigger, $days, $hours, $baselineDate, $baselineHours]) {
            $plans[$code] = MaintenancePlan::query()->updateOrCreate(
                ['code' => $code],
                [
                    'asset_id' => $assets[$assetCode]->getKey(),
                    'task' => $task,
                    'trigger_type' => $trigger,
                    'interval_days' => $days,
                    'interval_hours' => $hours,
                    'last_completion_date' => $baselineDate,
                    'last_completion_hours' => $baselineHours,
                    'source_label' => 'Synthetic teaching scenario',
                    'notes' => 'Illustrative interval for assessment. Not a manufacturer instruction.',
                    'is_active' => true,
                    'created_by' => $chief->getKey(),
                ],
            );
        }

        $orders = [
            'WO-DEMO-001' => [
                'plan' => 'CAL-03',
                'state' => WorkOrderState::Closed,
                'assigned_to' => $technician->getKey(),
                'created_at' => $day(-205)->setTime(8, 0),
                'started_at' => $day(-204)->setTime(9, 0),
                'submitted_at' => $day(-201)->setTime(15, 0),
                'actual_completion_date' => $day(-200)->toDateString(),
                'actual_completion_hours' => null,
                'evidence' => 'Hydraulic fluid sampled, seals inspected, synthetic pressure record attached.',
                'approved_at' => $day(-199)->setTime(10, 0),
            ],
            'WO-DEMO-002' => [
                'plan' => 'HRS-01',
                'state' => WorkOrderState::Closed,
                'assigned_to' => $technician->getKey(),
                'created_at' => $day(-50)->setTime(8, 0),
                'started_at' => $day(-45)->setTime(9, 0),
                'submitted_at' => $day(-42)->setTime(16, 0),
                'actual_completion_date' => $day(-40)->toDateString(),
                'actual_completion_hours' => 1200,
                'evidence' => 'Oil filters replaced at 1200 running hours; synthetic filter reference recorded.',
                'approved_at' => $day(-39)->setTime(8, 30),
            ],
            'WO-DEMO-003' => [
                'plan' => 'HRS-02',
                'state' => WorkOrderState::Submitted,
                'assigned_to' => $technician->getKey(),
                'created_at' => $day(-3)->setTime(8, 0),
                'started_at' => $day(-2)->setTime(10, 0),
                'submitted_at' => $day(-1)->setTime(17, 0),
                'actual_completion_date' => $day(-1)->toDateString(),
                'actual_completion_hours' => 3500,
                'evidence' => 'Fuel filters renewed and system bled; awaiting Chief Engineer review.',
                'approved_at' => null,
            ],
            'WO-DEMO-004' => [
                'plan' => 'CAL-01',
                'state' => WorkOrderState::InProgress,
                'assigned_to' => $technician->getKey(),
                'created_at' => $day(-1)->setTime(8, 0),
                'started_at' => $day(-1)->setTime(14, 0),
                'submitted_at' => null,
                'actual_completion_date' => null,
                'actual_completion_hours' => null,
                'evidence' => null,
                'approved_at' => null,
            ],
            'WO-DEMO-005' => [
                'plan' => 'HRS-03',
                'state' => WorkOrderState::Open,
                'assigned_to' => null,
                'created_at' => $day(-1)->setTime(9, 0),
                'started_at' => null,
                'submitted_at' => null,
                'actual_completion_date' => null,
                'actual_completion_hours' => null,
                'evidence' => null,
                'approved_at' => null,
            ],
            'WO-DEMO-006' => [
                'plan' => 'DUAL-01',
                'state' => WorkOrderState::Open,
                'assigned_to' => $technician->getKey(),
                'created_at' => $day(0)->setTime(7, 0),
                'started_at' => null,
                'submitted_at' => null,
                'actual_completion_date' => null,
                'actual_completion_hours' => null,
                'evidence' => null,
                'approved_at' => null,
            ],
        ];

        foreach ($orders as $reference => $definition) {
            $order = WorkOrder::query()->updateOrCreate(
                ['reference' => $reference],
                [
                    'plan_id' => $plans[$definition['plan']]->getKey(),
                    'state' => $definition['state'],
                    'assigned_to' => $definition['assigned_to'],
                    'created_by' => $chief->getKey(),
                    'started_at' => $definition['started_at'],
                    'started_by' => $definition['started_at'] ? $technician->getKey() : null,
                    'submitted_at' => $definition['submitted_at'],
                    'submitted_by' => $definition['submitted_at'] ? $technician->getKey() : null,
                    'actual_completion_date' => $definition['actual_completion_date'],
                    'actual_completion_hours' => $definition['actual_completion_hours'],
                    'completion_evidence' => $definition['evidence'],
                    'approved_at' => $definition['approved_at'],
                    'approved_by' => $definition['approved_at'] ? $chief->getKey() : null,
                    'closed_by' => $definition['approved_at'] ? $chief->getKey() : null,
                    'closure_notes' => $definition['approved_at'] ? 'Synthetic demonstration closure.' : null,
                ],
            );
            $order->forceFill([
                'created_at' => $definition['created_at'],
                'updated_at' => $definition['approved_at'] ?? $definition['submitted_at'] ?? $definition['created_at'],
            ])->save();

            if ($definition['submitted_at'] !== null) {
                WorkOrderSubmission::query()->updateOrCreate(
                    [
                        'work_order_id' => $order->getKey(),
                        'submitted_at' => $definition['submitted_at'],
                    ],
                    [
                        'submitted_by' => $technician->getKey(),
                        'actual_completion_date' => $definition['actual_completion_date'],
                        'actual_completion_hours' => $definition['actual_completion_hours'],
                        'completion_evidence' => $definition['evidence'],
                        'approved_at' => $definition['approved_at'],
                        'approved_by' => $definition['approved_at'] ? $chief->getKey() : null,
                    ],
                );
            }
        }

        $spares = [
            ['SP-001', 'Main engine lubricating oil filter', 'pcs', 10, 6],
            ['SP-002', 'Generator fuel filter element', 'pcs', 3, 6],
            ['SP-003', 'Marine lubricating oil', 'litre', 60, 40],
            ['SP-004', 'Engine coolant concentrate', 'litre', 25, 30],
            ['SP-005', 'Sea-water pump impeller kit', 'kit', 0, 2],
            ['SP-006', 'Steering hydraulic gasket set', 'set', 4, 2],
        ];

        $spareModels = [];
        foreach ($spares as [$code, $description, $unit, $quantity, $reorder]) {
            $spareModels[$code] = SpareItem::query()->updateOrCreate(
                ['code' => $code],
                [
                    'description' => $description,
                    'unit' => $unit,
                    'quantity_on_hand' => $quantity,
                    'reorder_level' => $reorder,
                    'is_active' => true,
                ],
            );
        }

        // Opening balances form the start of the stock ledger. Issues below are
        // posted against these receipts so every running balance reconciles.
        $openingBalances = [
            ['SP-001', 12],
            ['SP-002', 4],
            ['SP-003', 80],
            ['SP-004', 25],
            ['SP-005', 0],
            ['SP-006', 5],
        ];

        foreach ($openingBalances as [$spareCode, $openingQuantity]) {
            SpareMovement::query()->updateOrCreate(
                [
                    'spare_item_id' => $spareModels[$spareCode]->getKey(),
                    'work_order_id' => null,
                    'type' => SpareMovementType::Receipt,
                    'occurred_at' => $day(-365)->setTime(8, 0),
                ],
                [
                    'quantity' => $openingQuantity,
                    'balance_after' => $openingQuantity,
                    'actor_id' => $chief->getKey(),
                    'reason' => 'Opening balance for demonstration ledger.',
                ],
            );
        }

        $movements = [
            ['SP-001', 'WO-DEMO-002', SpareMovementType::Issue, -2, 10, $day(-40)->setTime(11, 0), 'Two filters used for completed oil-filter task.'],
            ['SP-003', 'WO-DEMO-004', SpareMovementType::Issue, -20, 60, $day(-1)->setTime(15, 0), 'Top-up oil issued to in-progress bilge pump task.'],
            ['SP-002', 'WO-DEMO-003', SpareMovementType::Issue, -1, 3, $day(-1)->setTime(12, 0), 'Fuel filter issued for generator service.'],
            ['SP-006', 'WO-DEMO-001', SpareMovementType::Issue, -1, 4, $day(-200)->setTime(10, 0), 'Gasket set used during steering inspection.'],
        ];

        foreach ($movements as [$spareCode, $orderReference, $type, $quantity, $balance, $occurredAt, $reason]) {
            SpareMovement::query()->updateOrCreate(
                [
                    'spare_item_id' => $spareModels[$spareCode]->getKey(),
                    'work_order_id' => WorkOrder::query()->where('reference', $orderReference)->value('id'),
                    'type' => $type,
                    'occurred_at' => $occurredAt,
                ],
                [
                    'quantity' => $quantity,
                    'balance_after' => $balance,
                    'actor_id' => $technician->getKey(),
                    'reason' => $reason,
                ],
            );
        }

        $auditExamples = [
            ['work_order.closed', WorkOrder::query()->where('reference', 'WO-DEMO-001')->first(), $chief, 'Approved synthetic closure.', ['from' => 'submitted', 'to' => 'closed'], $day(-199)->setTime(10, 0)],
            ['spare.issued', $spareModels['SP-001'], $technician, 'Two filters used for completed oil-filter task.', ['spare_code' => 'SP-001', 'quantity' => -2, 'balance_after' => 10], $day(-40)->setTime(11, 0)],
            ['work_order.submitted', WorkOrder::query()->where('reference', 'WO-DEMO-003')->first(), $technician, null, ['from' => 'in_progress', 'to' => 'submitted'], $day(-1)->setTime(17, 0)],
        ];

        foreach ($auditExamples as [$action, $subject, $actor, $reason, $changes, $createdAt]) {
            if ($subject === null) {
                continue;
            }

            $event = AuditEvent::query()->updateOrCreate(
                [
                    'action' => $action,
                    'auditable_type' => $subject->getMorphClass(),
                    'auditable_id' => $subject->getKey(),
                ],
                [
                    'actor_id' => $actor->getKey(),
                    'changes' => $changes,
                    'reason' => $reason,
                    'ip_address' => '127.0.0.1',
                ],
            );
            $event->forceFill(['created_at' => $createdAt])->save();
        }
    }
}
