<?php

namespace App\Http\Controllers;

use App\Actions\Maintenance\StoreMaintenanceAttachmentAction;
use App\Http\Requests\StoreMaintenanceAttachmentRequest;
use App\Models\Equipment;
use App\Models\MaintenanceAttachment;
use App\Models\MaintenanceOrder;
use App\Models\MaintenancePlan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MaintenanceAttachmentController extends Controller
{
    public function __construct(
        private readonly StoreMaintenanceAttachmentAction $storeMaintenanceAttachmentAction,
    ) {}

    public function storeForOrder(
        StoreMaintenanceAttachmentRequest $request,
        MaintenanceOrder $maintenanceOrder,
    ): RedirectResponse {
        $this->authorize('update', $maintenanceOrder);

        $equipment = $maintenanceOrder->equipment;

        if (! $equipment instanceof Equipment) {
            abort(404);
        }

        $this->storeMaintenanceAttachmentAction->handle(
            file: $request->file('file'),
            actor: $request->user(),
            equipment: $equipment,
            order: $maintenanceOrder,
            plan: $maintenanceOrder->plan,
            request: $request,
        );

        return back()->with('success', 'Anexo enviado para a ordem com sucesso.');
    }

    public function storeForEquipment(
        StoreMaintenanceAttachmentRequest $request,
        Equipment $equipment,
    ): RedirectResponse {
        $this->authorize('update', $equipment);

        $this->storeMaintenanceAttachmentAction->handle(
            file: $request->file('file'),
            actor: $request->user(),
            equipment: $equipment,
            request: $request,
        );

        return back()->with('success', 'Anexo enviado para o equipamento com sucesso.');
    }

    public function storeForPlan(
        StoreMaintenanceAttachmentRequest $request,
        MaintenancePlan $maintenancePlan,
    ): RedirectResponse {
        $this->authorize('update', $maintenancePlan);

        $equipment = $maintenancePlan->equipment;

        if (! $equipment instanceof Equipment) {
            abort(404);
        }

        $this->storeMaintenanceAttachmentAction->handle(
            file: $request->file('file'),
            actor: $request->user(),
            equipment: $equipment,
            plan: $maintenancePlan,
            request: $request,
        );

        return back()->with('success', 'Anexo enviado para o plano com sucesso.');
    }

    public function download(MaintenanceAttachment $attachment): StreamedResponse
    {
        if ($attachment->order !== null) {
            $this->authorize('view', $attachment->order);
        } elseif ($attachment->plan !== null) {
            $this->authorize('view', $attachment->plan);
        } elseif ($attachment->equipment !== null) {
            $this->authorize('view', $attachment->equipment);
        } else {
            abort(403);
        }

        return Storage::disk('public')->download(
            $attachment->file_path,
            $attachment->original_name ?? $attachment->file_name,
        );
    }
}
