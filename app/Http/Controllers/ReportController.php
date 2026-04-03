<?php

namespace App\Http\Controllers;

use App\Models\Equipment;
use App\Models\EquipmentCategory;
use App\Models\MaintenanceOrder;
use App\Models\User;
use App\Services\ExecutiveReportService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(
        private readonly ExecutiveReportService $executiveReportService,
    ) {}

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', MaintenanceOrder::class);

        $filters = $request->only([
            'start_date',
            'end_date',
            'status',
            'assigned_user_id',
            'equipment_id',
            'category_id',
            'maintenance_type',
        ]);

        $query = $this->filteredOrders($filters);

        $orders = (clone $query)
            ->with([
                'equipment:id,name,code,equipment_category_id',
                'assignedUser:id,name',
            ])
            ->latest('scheduled_at')
            ->paginate(12)
            ->withQueryString();

        $summaryQuery = $this->filteredOrders($filters);

        return Inertia::render('Report/Index', [
            'filters' => $filters,
            'orders' => $orders,
            'summary' => [
                'total_orders' => (clone $summaryQuery)->count(),
                'completed_orders' => (clone $summaryQuery)->whereNotNull('completed_at')->count(),
                'overdue_orders' => (clone $summaryQuery)->where('status', 'overdue')->count(),
                'total_cost' => (float) (clone $summaryQuery)->sum('total_cost'),
                'downtime_minutes' => (int) (clone $summaryQuery)->sum('downtime_minutes'),
            ],
            'executive' => $this->executiveReportService->build($this->filteredOrders($filters)),
            'users' => User::query()
                ->forCompany($request->user()?->company_id)
                ->orderBy('name')
                ->get(['id', 'name']),
            'equipments' => Equipment::query()->orderBy('name')->get(['id', 'name']),
            'categories' => EquipmentCategory::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $this->authorize('viewAny', MaintenanceOrder::class);

        $orders = $this->filteredOrders($request->only([
            'start_date',
            'end_date',
            'status',
            'assigned_user_id',
            'equipment_id',
            'category_id',
            'maintenance_type',
        ]))
            ->with([
                'equipment:id,name,code,equipment_category_id',
                'equipment.category:id,name',
                'assignedUser:id,name',
            ])
            ->latest('scheduled_at')
            ->get();

        return response()->streamDownload(function () use ($orders): void {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, [
                'Numero',
                'Titulo',
                'Status',
                'Tipo',
                'Categoria',
                'Equipamento',
                'Responsavel',
                'Programada',
                'Concluida',
                'Custo total',
            ]);

            foreach ($orders as $order) {
                fputcsv($handle, [
                    $order->order_number ?: $order->id,
                    $order->title,
                    $order->status->label(),
                    $order->maintenance_type?->label(),
                    $order->equipment?->category?->name,
                    $order->equipment?->name,
                    $order->assignedUser?->name,
                    optional($order->scheduled_at)->format('d/m/Y H:i'),
                    optional($order->completed_at)->format('d/m/Y H:i'),
                    $order->total_cost,
                ]);
            }

            fclose($handle);
        }, 'relatorio-manutencore.csv');
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function filteredOrders(array $filters)
    {
        return MaintenanceOrder::query()
            ->when($filters['start_date'] ?? null, fn ($query, string $date) => $query->whereDate('scheduled_at', '>=', $date))
            ->when($filters['end_date'] ?? null, fn ($query, string $date) => $query->whereDate('scheduled_at', '<=', $date))
            ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->when($filters['assigned_user_id'] ?? null, fn ($query, string $userId) => $query->where('assigned_user_id', $userId))
            ->when($filters['equipment_id'] ?? null, fn ($query, string $equipmentId) => $query->where('equipment_id', $equipmentId))
            ->when($filters['maintenance_type'] ?? null, fn ($query, string $type) => $query->where('maintenance_type', $type))
            ->when($filters['category_id'] ?? null, function ($query, string $categoryId): void {
                $query->whereHas('equipment', fn ($equipmentQuery) => $equipmentQuery->where('equipment_category_id', $categoryId));
            });
    }
}
