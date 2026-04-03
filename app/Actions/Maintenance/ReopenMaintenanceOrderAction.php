<?php

namespace App\Actions\Maintenance;

use App\Enums\MaintenanceOrderStatus;
use App\Models\MaintenanceOrder;
use App\Models\User;
use App\Services\MaintenanceHistoryService;

class ReopenMaintenanceOrderAction
{
    public function __construct(
        private readonly MaintenanceHistoryService $historyService,
    ) {}

    public function handle(MaintenanceOrder $order, User $actor, ?string $reason = null): MaintenanceOrder
    {
        $existingObservations = trim((string) $order->observations);
        $reason = trim((string) $reason);

        $order->fill([
            'status' => MaintenanceOrderStatus::REOPENED,
            'reopened_at' => now(),
            'completed_at' => null,
            'closed_by_user_id' => null,
            'observations' => $reason !== ''
                ? trim($existingObservations.' '.$reason)
                : $order->observations,
        ]);
        $order->save();

        $this->historyService->record(
            companyId: $order->company_id,
            action: 'maintenance_order.reopened',
            description: "Ordem #{$order->id} reaberta por {$actor->name}.",
            actor: $actor,
            order: $order,
            metadata: ['reason' => $reason !== '' ? $reason : null],
        );

        return $order;
    }
}
