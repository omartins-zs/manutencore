<?php

namespace App\Services;

use App\Enums\MaintenanceOrderStatus;
use App\Models\MaintenanceOrder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class ExecutiveReportService
{
    /**
     * @param  Builder<MaintenanceOrder>  $baseQuery
     * @return array<string, mixed>
     */
    public function build(Builder $baseQuery): array
    {
        /** @var Collection<int, MaintenanceOrder> $completedOrders */
        $completedOrders = (clone $baseQuery)
            ->with('assignedUser:id,name')
            ->whereNotNull('completed_at')
            ->get([
                'id',
                'status',
                'scheduled_at',
                'started_at',
                'completed_at',
                'actual_duration_minutes',
                'total_cost',
                'assigned_user_id',
            ]);

        $backlogStatuses = [
            MaintenanceOrderStatus::OPEN->value,
            MaintenanceOrderStatus::SCHEDULED->value,
            MaintenanceOrderStatus::PENDING->value,
            MaintenanceOrderStatus::IN_PROGRESS->value,
            MaintenanceOrderStatus::WAITING_PART->value,
            MaintenanceOrderStatus::PAUSED->value,
            MaintenanceOrderStatus::OVERDUE->value,
            MaintenanceOrderStatus::REOPENED->value,
        ];

        $backlogQuery = (clone $baseQuery)->whereIn('status', $backlogStatuses);
        $oldestBacklogOrder = (clone $backlogQuery)->oldest('scheduled_at')->first(['scheduled_at']);

        $mttrMinutes = $this->calculateMttrMinutes($completedOrders);
        $completedCount = $completedOrders->count();
        $averageCost = round((float) $completedOrders->avg('total_cost'), 2);

        $costByCategory = (clone $baseQuery)
            ->join('equipments', 'equipments.id', '=', 'maintenance_orders.equipment_id')
            ->leftJoin('equipment_categories', 'equipment_categories.id', '=', 'equipments.equipment_category_id')
            ->selectRaw("COALESCE(equipment_categories.name, 'Sem categoria') as label")
            ->selectRaw('COUNT(maintenance_orders.id) as orders_count')
            ->selectRaw('COALESCE(SUM(maintenance_orders.total_cost), 0) as total_cost')
            ->groupBy('equipment_categories.name')
            ->orderByDesc('total_cost')
            ->limit(8)
            ->toBase()
            ->get();

        $costByEquipment = (clone $baseQuery)
            ->join('equipments', 'equipments.id', '=', 'maintenance_orders.equipment_id')
            ->selectRaw("CONCAT(equipments.name, ' - ', equipments.code) as label")
            ->selectRaw('COUNT(maintenance_orders.id) as orders_count')
            ->selectRaw('COALESCE(SUM(maintenance_orders.total_cost), 0) as total_cost')
            ->groupBy('equipments.id', 'equipments.name', 'equipments.code')
            ->orderByDesc('total_cost')
            ->limit(8)
            ->toBase()
            ->get();

        return [
            'overview' => [
                'mttr_minutes' => $mttrMinutes,
                'mttr_hours' => round($mttrMinutes / 60, 1),
                'completed_count' => $completedCount,
                'average_order_cost' => $averageCost,
            ],
            'backlog' => [
                'total' => (clone $backlogQuery)->count(),
                'overdue' => (clone $backlogQuery)->where('status', MaintenanceOrderStatus::OVERDUE->value)->count(),
                'waiting_part' => (clone $backlogQuery)->where('status', MaintenanceOrderStatus::WAITING_PART->value)->count(),
                'in_progress' => (clone $backlogQuery)->where('status', MaintenanceOrderStatus::IN_PROGRESS->value)->count(),
                'reopened' => (clone $backlogQuery)->where('status', MaintenanceOrderStatus::REOPENED->value)->count(),
                'oldest_days' => $oldestBacklogOrder?->scheduled_at
                    ? now()->diffInDays($oldestBacklogOrder->scheduled_at)
                    : 0,
            ],
            'cost_by_category' => $costByCategory
                ->map(function (object $row): array {
                    return [
                        'label' => (string) $row->label,
                        'orders_count' => (int) $row->orders_count,
                        'total_cost' => (float) $row->total_cost,
                    ];
                })
                ->values(),
            'cost_by_equipment' => $costByEquipment
                ->map(function (object $row): array {
                    return [
                        'label' => (string) $row->label,
                        'orders_count' => (int) $row->orders_count,
                        'total_cost' => (float) $row->total_cost,
                    ];
                })
                ->values(),
            'top_technicians' => $completedOrders
                ->groupBy('assigned_user_id')
                ->map(function (Collection $orders, int|string|null $userId): array {
                    /** @var MaintenanceOrder $sample */
                    $sample = $orders->first();

                    return [
                        'user_id' => $userId ? (int) $userId : null,
                        'name' => (string) data_get($sample, 'assignedUser.name', 'Sem responsável'),
                        'completed_orders' => $orders->count(),
                        'average_cost' => round((float) $orders->avg('total_cost'), 2),
                    ];
                })
                ->sortByDesc('completed_orders')
                ->take(5)
                ->values(),
        ];
    }

    /**
     * @param  Collection<int, MaintenanceOrder>  $completedOrders
     */
    private function calculateMttrMinutes(Collection $completedOrders): float
    {
        $durations = $completedOrders
            ->map(function (MaintenanceOrder $order): float {
                if ($order->actual_duration_minutes !== null) {
                    return (float) $order->actual_duration_minutes;
                }

                if ($order->started_at !== null && $order->completed_at !== null) {
                    return (float) $order->started_at->diffInMinutes($order->completed_at);
                }

                return (float) $order->scheduled_at->diffInMinutes($order->completed_at);
            })
            ->values();

        if ($durations->isEmpty()) {
            return 0.0;
        }

        return round((float) $durations->avg(), 1);
    }
}
