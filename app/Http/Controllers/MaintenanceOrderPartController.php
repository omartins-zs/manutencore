<?php

namespace App\Http\Controllers;

use App\Actions\Inventory\RegisterOrderPartAction;
use App\Http\Requests\StoreOrderPartRequest;
use App\Models\MaintenanceOrder;
use App\Models\Part;
use Illuminate\Http\RedirectResponse;

class MaintenanceOrderPartController extends Controller
{
    public function __construct(
        private readonly RegisterOrderPartAction $registerOrderPartAction,
    ) {}

    public function store(StoreOrderPartRequest $request, MaintenanceOrder $maintenanceOrder): RedirectResponse
    {
        $this->authorize('update', $maintenanceOrder);

        $part = Part::query()->findOrFail($request->validated('part_id'));

        $this->registerOrderPartAction->handle(
            order: $maintenanceOrder,
            part: $part,
            quantity: (float) $request->validated('quantity'),
            unitCost: $request->filled('unit_cost') ? (float) $request->validated('unit_cost') : null,
            reason: $request->validated('reason'),
            actor: $request->user(),
        );

        return to_route('maintenance-orders.show', $maintenanceOrder)->with('success', 'Peça vinculada à ordem com sucesso.');
    }
}
