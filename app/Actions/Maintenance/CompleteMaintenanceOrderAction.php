<?php

namespace App\Actions\Maintenance;

use App\Enums\MaintenanceOrderStatus;
use App\Models\MaintenanceOrder;
use App\Models\User;
use App\Services\MaintenanceHistoryService;
use Illuminate\Validation\ValidationException;

class CompleteMaintenanceOrderAction
{
    public function __construct(
        private readonly MaintenanceHistoryService $historyService,
    ) {}

    /**
     * @throws ValidationException
     */
    public function handle(MaintenanceOrder $order, User $actor, ?string $observations = null): MaintenanceOrder
    {
        if ($order->hasPendingRequiredChecklistItems()) {
            throw ValidationException::withMessages([
                'checklist' => 'Todos os itens obrigatórios do checklist devem ser concluídos.',
            ]);
        }

        if (! $order->hasRequiredPhotoEvidence()) {
            throw ValidationException::withMessages([
                'attachments' => 'Envie ao menos uma imagem para cada item obrigatório que exige foto antes de concluir a ordem.',
            ]);
        }

        $previousStatus = $order->status;

        $order->fill([
            'status' => MaintenanceOrderStatus::COMPLETED,
            'completed_at' => now(),
            'closed_by_user_id' => $actor->id,
            'observations' => $observations ?: $order->observations,
        ]);
        $order->save();

        $this->historyService->record(
            companyId: $order->company_id,
            action: 'maintenance_order.completed',
            description: "Ordem #{$order->id} concluída por {$actor->name}.",
            actor: $actor,
            order: $order,
            metadata: [
                'old_status' => $previousStatus->value,
                'new_status' => $order->status->value,
            ],
        );

        return $order;
    }
}
