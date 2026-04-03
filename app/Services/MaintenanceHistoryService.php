<?php

namespace App\Services;

use App\Models\Equipment;
use App\Models\MaintenanceHistory;
use App\Models\MaintenanceOrder;
use App\Models\User;

class MaintenanceHistoryService
{
    public function record(
        int $companyId,
        string $action,
        string $description,
        ?User $actor = null,
        ?MaintenanceOrder $order = null,
        ?Equipment $equipment = null,
        ?array $metadata = null,
    ): MaintenanceHistory {
        $equipmentId = $equipment?->id;

        if ($equipmentId === null && $order !== null) {
            $equipmentId = $order->equipment_id;
        }

        return MaintenanceHistory::create([
            'company_id' => $companyId,
            'maintenance_order_id' => $order?->id,
            'equipment_id' => $equipmentId,
            'user_id' => $actor?->id,
            'action' => $action,
            'description' => $description,
            'metadata' => $metadata,
        ]);
    }
}
