<?php

namespace App\Actions\Inventory;

use App\Enums\PartMovementType;
use App\Models\MaintenanceOrder;
use App\Models\MaintenanceOrderPart;
use App\Models\Part;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class RegisterOrderPartAction
{
    public function __construct(
        private readonly AdjustPartStockAction $adjustPartStockAction,
    ) {}

    public function handle(
        MaintenanceOrder $order,
        Part $part,
        float $quantity,
        ?float $unitCost,
        ?string $reason,
        ?User $actor = null,
    ): MaintenanceOrderPart {
        return DB::transaction(function () use ($order, $part, $quantity, $unitCost, $reason, $actor): MaintenanceOrderPart {
            $resolvedUnitCost = $unitCost ?? (float) ($part->average_cost ?? 0);

            $line = MaintenanceOrderPart::query()->updateOrCreate(
                [
                    'maintenance_order_id' => $order->id,
                    'part_id' => $part->id,
                ],
                [
                    'quantity' => $quantity,
                    'unit_cost' => $resolvedUnitCost,
                    'total_cost' => $quantity * $resolvedUnitCost,
                ],
            );

            $this->adjustPartStockAction->handle(
                part: $part,
                movementType: PartMovementType::EXIT,
                quantity: $quantity,
                unitCost: $resolvedUnitCost,
                reason: $reason,
                actor: $actor,
                relatedOrderId: $order->id,
            );

            $order->recalculateTotalCost();

            return $line;
        });
    }
}
