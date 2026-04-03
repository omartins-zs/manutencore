<?php

namespace App\Actions\Maintenance;

use App\Actions\Audit\RecordAuditAction;
use App\Enums\AttachmentType;
use App\Models\Equipment;
use App\Models\MaintenanceAttachment;
use App\Models\MaintenanceOrder;
use App\Models\MaintenancePlan;
use App\Models\User;
use App\Services\MaintenanceHistoryService;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

class StoreMaintenanceAttachmentAction
{
    public function __construct(
        private readonly MaintenanceHistoryService $historyService,
        private readonly RecordAuditAction $recordAuditAction,
    ) {}

    public function handle(
        UploadedFile $file,
        User $actor,
        Equipment $equipment,
        ?MaintenanceOrder $order = null,
        ?MaintenancePlan $plan = null,
        ?Request $request = null,
    ): MaintenanceAttachment {
        $extension = $file->getClientOriginalExtension() ?: $file->extension() ?: 'bin';
        $storedFileName = Str::uuid()->toString().'.'.$extension;
        $path = $file->storeAs(
            "maintenance-attachments/company-{$equipment->company_id}",
            $storedFileName,
            'public',
        );

        $attachment = MaintenanceAttachment::create([
            'company_id' => $equipment->company_id,
            'maintenance_order_id' => $order?->id,
            'maintenance_plan_id' => $plan?->id,
            'equipment_id' => $equipment->id,
            'uploaded_by_user_id' => $actor->id,
            'file_name' => $storedFileName,
            'original_name' => $file->getClientOriginalName(),
            'file_path' => $path,
            'mime_type' => $file->getClientMimeType() ?: 'application/octet-stream',
            'size_bytes' => $file->getSize() ?: 0,
            'type' => $this->resolveType($file),
        ]);

        $description = match (true) {
            $order !== null => "Anexo {$attachment->original_name} enviado para a ordem #{$order->id}.",
            $plan !== null => "Anexo {$attachment->original_name} enviado para o plano {$plan->name}.",
            default => "Anexo {$attachment->original_name} enviado para o equipamento {$equipment->name}.",
        };

        $this->historyService->record(
            companyId: $equipment->company_id,
            action: 'maintenance_attachment.created',
            description: $description,
            actor: $actor,
            order: $order,
            equipment: $equipment,
            metadata: [
                'attachment_id' => $attachment->id,
                'attachment_type' => $attachment->type->value,
                'maintenance_plan_id' => $plan?->id,
            ],
        );

        $this->recordAuditAction->handle(
            companyId: $equipment->company_id,
            action: 'maintenance_attachment.created',
            user: $actor,
            auditable: $attachment,
            newValues: $attachment->only($attachment->getFillable()),
            request: $request,
        );

        return $attachment;
    }

    private function resolveType(UploadedFile $file): AttachmentType
    {
        $mimeType = $file->getClientMimeType() ?: '';

        if (str_starts_with($mimeType, 'image/')) {
            return AttachmentType::IMAGE;
        }

        if (str_starts_with($mimeType, 'video/')) {
            return AttachmentType::VIDEO;
        }

        if (str_starts_with($mimeType, 'application/') || str_starts_with($mimeType, 'text/')) {
            return AttachmentType::DOCUMENT;
        }

        return AttachmentType::OTHER;
    }
}
