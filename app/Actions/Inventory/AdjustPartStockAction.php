<?php

namespace App\Actions\Inventory;

use App\Enums\PartMovementType;
use App\Models\Part;
use App\Models\PartStockMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AdjustPartStockAction
{
    /**
     * @throws ValidationException
     */
    public function handle(
        Part $part,
        PartMovementType $movementType,
        float $quantity,
        ?float $unitCost,
        ?string $reason,
        ?User $actor = null,
        ?int $relatedOrderId = null,
    ): PartStockMovement {
        if ($quantity <= 0) {
            throw ValidationException::withMessages([
                'quantity' => 'A quantidade deve ser maior que zero.',
            ]);
        }

        return DB::transaction(function () use (
            $part,
            $movementType,
            $quantity,
            $unitCost,
            $reason,
            $actor,
            $relatedOrderId,
        ): PartStockMovement {
            $delta = in_array($movementType, [PartMovementType::EXIT, PartMovementType::RESERVATION], true)
                ? -1 * $quantity
                : $quantity;

            $newStock = (float) $part->current_stock + $delta;

            if ($newStock < 0) {
                throw ValidationException::withMessages([
                    'quantity' => 'Estoque insuficiente para esta movimentação.',
                ]);
            }

            $part->forceFill([
                'current_stock' => $newStock,
                'average_cost' => $unitCost ?? $part->average_cost,
            ])->save();

            return PartStockMovement::create([
                'company_id' => $part->company_id,
                'part_id' => $part->id,
                'movement_type' => $movementType,
                'quantity' => $quantity,
                'unit_cost' => $unitCost,
                'reason' => $reason,
                'related_order_id' => $relatedOrderId,
                'performed_by_user_id' => $actor?->id,
                'created_at' => now(),
            ]);
        });
    }
}
