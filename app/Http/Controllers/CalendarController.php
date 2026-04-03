<?php

namespace App\Http\Controllers;

use App\Enums\MaintenanceOrderStatus;
use App\Models\Company;
use App\Models\MaintenanceOrder;
use App\Models\User;
use App\Services\MaintenanceScheduleConflictService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CalendarController extends Controller
{
    public function __construct(
        private readonly MaintenanceScheduleConflictService $scheduleConflictService,
    ) {}

    public function __invoke(Request $request): Response
    {
        $this->authorize('viewAny', MaintenanceOrder::class);
        $companyId = $request->user()?->company_id;

        $mode = $request->string('mode')->toString() === 'month' ? 'month' : 'week';
        $offset = (int) $request->integer('offset', 0);

        if ($mode === 'month') {
            $start = now()->startOfMonth()->addMonths($offset);
            $end = $start->copy()->endOfMonth();
        } else {
            $start = now()->startOfWeek()->addDays($offset * 7);
            $end = $start->copy()->endOfWeek();
        }

        $orders = MaintenanceOrder::query()
            ->with(['equipment:id,name,code', 'assignedUser:id,name'])
            ->whereBetween('scheduled_at', [$start, $end])
            ->orderBy('scheduled_at')
            ->get();

        $conflictPairs = $orders
            ->filter(fn (MaintenanceOrder $order) => $order->assigned_user_id !== null)
            ->map(function (MaintenanceOrder $order) {
                /** @var Company|null $company */
                $company = $order->company()->first();

                if (! $company instanceof Company) {
                    return null;
                }

                $conflicts = $this->scheduleConflictService->conflictsFor(
                    $company,
                    $order->assigned_user_id,
                    $order->scheduled_at ?? now(),
                    $order->estimated_duration_minutes,
                    $order->id,
                );

                return [
                    'order_id' => $order->id,
                    'conflict_ids' => $conflicts->pluck('id')->values()->all(),
                ];
            })
            ->filter()
            ->filter(fn (array $item) => $item['conflict_ids'] !== [])
            ->values();

        return Inertia::render('Calendar/Index', [
            'range' => [
                'start' => $start->toDateString(),
                'end' => $end->toDateString(),
                'offset' => $offset,
                'mode' => $mode,
            ],
            'orders' => $orders,
            'technicians' => User::query()
                ->forCompany($companyId)
                ->whereIn('role', ['owner', 'admin', 'technician'])
                ->active()
                ->orderBy('name')
                ->get(['id', 'name']),
            'highlightStatuses' => [
                MaintenanceOrderStatus::OVERDUE->value,
                MaintenanceOrderStatus::WAITING_PART->value,
                MaintenanceOrderStatus::IN_PROGRESS->value,
            ],
            'conflicts' => $conflictPairs,
            'canManageOrders' => $request->user()?->can('create', MaintenanceOrder::class) ?? false,
        ]);
    }
}
