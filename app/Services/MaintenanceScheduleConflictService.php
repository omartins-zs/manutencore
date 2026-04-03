<?php

namespace App\Services;

use App\Enums\MaintenanceOrderStatus;
use App\Models\Company;
use App\Models\MaintenanceOrder;
use App\Support\CompanySettings;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

class MaintenanceScheduleConflictService
{
    /**
     * @return Collection<int, MaintenanceOrder>
     */
    public function conflictsFor(
        Company $company,
        ?int $assignedUserId,
        CarbonInterface|string $scheduledAt,
        ?int $estimatedDurationMinutes = null,
        ?int $ignoreOrderId = null,
    ): Collection {
        if ($assignedUserId === null) {
            return new Collection;
        }

        $start = Carbon::parse($scheduledAt);
        $duration = max($estimatedDurationMinutes ?? 60, 1);
        $buffer = CompanySettings::scheduleConflictBufferMinutes($company);
        $windowStart = $start->copy()->subMinutes($buffer);
        $windowEnd = $start->copy()->addMinutes($duration + $buffer);

        return MaintenanceOrder::withoutGlobalScopes()
            ->with(['equipment:id,name,code', 'assignedUser:id,name'])
            ->where('company_id', $company->id)
            ->where('assigned_user_id', $assignedUserId)
            ->when($ignoreOrderId, fn ($query) => $query->whereKeyNot($ignoreOrderId))
            ->whereIn('status', [
                MaintenanceOrderStatus::OPEN->value,
                MaintenanceOrderStatus::SCHEDULED->value,
                MaintenanceOrderStatus::PENDING->value,
                MaintenanceOrderStatus::IN_PROGRESS->value,
                MaintenanceOrderStatus::WAITING_PART->value,
                MaintenanceOrderStatus::PAUSED->value,
                MaintenanceOrderStatus::OVERDUE->value,
                MaintenanceOrderStatus::REOPENED->value,
            ])
            ->whereBetween('scheduled_at', [
                $start->copy()->subDay(),
                $start->copy()->addDay(),
            ])
            ->get()
            ->filter(function (MaintenanceOrder $order) use ($windowStart, $windowEnd, $buffer): bool {
                $orderStart = $order->scheduled_at->copy()->subMinutes($buffer);
                $orderDuration = max($order->estimated_duration_minutes ?? 60, 1);
                $orderEnd = $order->scheduled_at->copy()->addMinutes($orderDuration + $buffer);

                return $orderStart->lt($windowEnd) && $orderEnd->gt($windowStart);
            })
            ->values();
    }
}
