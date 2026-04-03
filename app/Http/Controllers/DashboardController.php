<?php

namespace App\Http\Controllers;

use App\Enums\MaintenanceOrderStatus;
use App\Models\Alert;
use App\Models\Equipment;
use App\Models\MaintenanceOrder;
use App\Services\MaintenanceSlaService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __construct(
        private readonly MaintenanceSlaService $maintenanceSlaService,
    ) {}

    public function __invoke(Request $request): Response
    {
        $this->authorize('viewAny', Equipment::class);

        $equipmentTotal = Equipment::query()->count();
        $pendingTotal = MaintenanceOrder::query()
            ->whereIn('status', [
                MaintenanceOrderStatus::PENDING->value,
                MaintenanceOrderStatus::IN_PROGRESS->value,
                MaintenanceOrderStatus::REOPENED->value,
            ])
            ->count();

        $overdueTotal = MaintenanceOrder::query()
            ->where('status', MaintenanceOrderStatus::OVERDUE->value)
            ->count();

        $completedThisMonth = MaintenanceOrder::query()
            ->where('status', MaintenanceOrderStatus::COMPLETED->value)
            ->whereBetween('completed_at', [now()->startOfMonth(), now()->endOfMonth()])
            ->get();

        $waitingPartTotal = MaintenanceOrder::query()
            ->where('status', MaintenanceOrderStatus::WAITING_PART->value)
            ->count();

        $activeOrders = MaintenanceOrder::query()
            ->with(['equipment:id,name,code'])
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
            ->orderBy('scheduled_at')
            ->get();

        $slaBreachedOrders = $activeOrders
            ->filter(fn (MaintenanceOrder $order) => $this->maintenanceSlaService->isResponseBreached($order) || $this->maintenanceSlaService->isResolutionBreached($order))
            ->values();

        $slaWatchlist = $slaBreachedOrders
            ->sortBy(fn (MaintenanceOrder $order) => $order->sla_resolution_deadline_at ?? $order->scheduled_at)
            ->take(6)
            ->values();

        $completedOrdersCount = $completedThisMonth->count();
        $slaCompliantCount = $completedThisMonth
            ->filter(fn (MaintenanceOrder $order) => $this->maintenanceSlaService->isCompliant($order))
            ->count();
        $slaComplianceRate = $completedOrdersCount > 0
            ? round(($slaCompliantCount / $completedOrdersCount) * 100, 1)
            : 100.0;

        $recentAlerts = Alert::query()
            ->latest()
            ->limit(6)
            ->get(['id', 'type', 'level', 'title', 'message', 'is_read', 'created_at']);

        $upcomingOrders = $activeOrders->take(8)->values();

        return Inertia::render('Dashboard', [
            'kpis' => [
                'equipments_total' => $equipmentTotal,
                'maintenance_pending' => $pendingTotal,
                'maintenance_overdue' => $overdueTotal,
                'maintenance_completed_month' => $completedOrdersCount,
                'waiting_part_total' => $waitingPartTotal,
                'sla_breached_total' => $slaBreachedOrders->count(),
                'sla_compliance_rate' => $slaComplianceRate,
            ],
            'recent_alerts' => $recentAlerts,
            'upcoming_orders' => $upcomingOrders,
            'sla_watchlist' => $slaWatchlist,
        ]);
    }
}
