<?php

namespace App\Services;

use App\Enums\SpareMovementType;
use App\Enums\WorkOrderState;
use App\Models\SpareItem;
use App\Models\SpareMovement;
use App\Models\User;
use App\Models\WorkOrder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockService
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function issue(
        SpareItem $spare,
        WorkOrder $order,
        float $quantity,
        User $actor,
        ?string $reason = null,
    ): SpareMovement {
        if ($quantity <= 0) {
            throw ValidationException::withMessages([
                'quantity' => 'The issue quantity must be greater than zero.',
            ]);
        }

        return DB::transaction(function () use ($spare, $order, $quantity, $actor, $reason): SpareMovement {
            $lockedOrder = WorkOrder::query()->whereKey($order->getKey())->lockForUpdate()->firstOrFail();

            if ($lockedOrder->state !== WorkOrderState::InProgress) {
                throw ValidationException::withMessages([
                    'work_order_id' => 'Spare parts can only be issued to an in-progress work order.',
                ]);
            }

            $item = SpareItem::query()->whereKey($spare->getKey())->lockForUpdate()->firstOrFail();

            if (! $item->is_active) {
                throw ValidationException::withMessages([
                    'spare_item_id' => 'This spare item is inactive.',
                ]);
            }

            $before = (float) $item->quantity_on_hand;
            if ($quantity > $before) {
                throw ValidationException::withMessages([
                    'quantity' => 'Insufficient stock. Only '.number_format($before, 2).' '.$item->unit.' are available.',
                ]);
            }

            $after = round($before - $quantity, 2);
            $item->update(['quantity_on_hand' => $after]);

            $movement = SpareMovement::create([
                'spare_item_id' => $item->getKey(),
                'work_order_id' => $lockedOrder->getKey(),
                'type' => SpareMovementType::Issue,
                'quantity' => -$quantity,
                'balance_after' => $after,
                'actor_id' => $actor->getKey(),
                'reason' => $reason,
                'occurred_at' => now(),
            ]);

            $this->auditLogger->log('spare.issued', $movement, [
                'spare_code' => $item->code,
                'work_order' => $lockedOrder->reference,
                'quantity' => -$quantity,
                'balance_before' => $before,
                'balance_after' => $after,
            ], $reason, $actor);

            return $movement;
        });
    }

    public function adjust(SpareItem $spare, float $newQuantity, User $actor, string $reason): SpareMovement
    {
        if ($newQuantity < 0) {
            throw ValidationException::withMessages([
                'quantity_on_hand' => 'The adjusted stock quantity cannot be negative.',
            ]);
        }

        if (trim($reason) === '') {
            throw ValidationException::withMessages([
                'reason' => 'A correction reason is required.',
            ]);
        }

        return DB::transaction(function () use ($spare, $newQuantity, $actor, $reason): SpareMovement {
            $item = SpareItem::query()->whereKey($spare->getKey())->lockForUpdate()->firstOrFail();
            $before = (float) $item->quantity_on_hand;
            $delta = round($newQuantity - $before, 2);

            if (abs($delta) < 0.005) {
                throw ValidationException::withMessages([
                    'quantity_on_hand' => 'The adjusted quantity is unchanged.',
                ]);
            }

            $item->update(['quantity_on_hand' => $newQuantity]);

            $movement = SpareMovement::create([
                'spare_item_id' => $item->getKey(),
                'work_order_id' => null,
                'type' => SpareMovementType::Adjustment,
                'quantity' => $delta,
                'balance_after' => $newQuantity,
                'actor_id' => $actor->getKey(),
                'reason' => $reason,
                'occurred_at' => now(),
            ]);

            $this->auditLogger->log('spare.adjusted', $movement, [
                'spare_code' => $item->code,
                'quantity_delta' => $delta,
                'balance_before' => $before,
                'balance_after' => $newQuantity,
            ], $reason, $actor);

            return $movement;
        });
    }
}
