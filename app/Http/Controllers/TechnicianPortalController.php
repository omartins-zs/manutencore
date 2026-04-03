<?php

namespace App\Http\Controllers;

use App\Enums\MaintenanceOrderStatus;
use App\Models\MaintenanceOrder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TechnicianPortalController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $this->authorize('viewAny', MaintenanceOrder::class);

        $user = $request->user();
        $query = MaintenanceOrder::query()
            ->with(['equipment:id,name,code,location', 'plan:id,name'])
            ->when($user->isTechnician(), fn ($builder) => $builder->where('assigned_user_id', $user->id))
            ->whereIn('status', [
                MaintenanceOrderStatus::OPEN->value,
                MaintenanceOrderStatus::SCHEDULED->value,
                MaintenanceOrderStatus::PENDING->value,
                MaintenanceOrderStatus::IN_PROGRESS->value,
                MaintenanceOrderStatus::WAITING_PART->value,
                MaintenanceOrderStatus::PAUSED->value,
                MaintenanceOrderStatus::OVERDUE->value,
                MaintenanceOrderStatus::REOPENED->value,
            ]);

        return Inertia::render('TechnicianPortal/Index', [
            'orders' => $query->orderBy('scheduled_at')->get(),
            'stats' => [
                'assigned' => (clone $query)->count(),
                'in_progress' => (clone $query)->where('status', MaintenanceOrderStatus::IN_PROGRESS->value)->count(),
                'waiting_part' => (clone $query)->where('status', MaintenanceOrderStatus::WAITING_PART->value)->count(),
                'overdue' => (clone $query)->where('status', MaintenanceOrderStatus::OVERDUE->value)->count(),
            ],
        ]);
    }
}
