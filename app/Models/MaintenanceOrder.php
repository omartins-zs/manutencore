<?php

namespace App\Models;

use App\Enums\AttachmentType;
use App\Enums\ChecklistInputType;
use App\Enums\MaintenanceOrderStatus;
use App\Enums\MaintenancePriority;
use App\Enums\MaintenanceType;
use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $company_id
 * @property int $equipment_id
 * @property int|null $maintenance_plan_id
 * @property int|null $assigned_user_id
 * @property int|null $closed_by_user_id
 * @property MaintenanceType $maintenance_type
 * @property MaintenancePriority $priority
 * @property MaintenanceOrderStatus $status
 * @property Carbon $scheduled_at
 * @property Carbon|null $started_at
 * @property Carbon|null $completed_at
 * @property Carbon|null $reopened_at
 * @property string|null $observations
 * @property-read Equipment|null $equipment
 * @property-read MaintenancePlan|null $plan
 * @property-read User|null $assignedUser
 */
class MaintenanceOrder extends Model
{
    use BelongsToCompany, HasFactory, SoftDeletes;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'company_id',
        'equipment_id',
        'maintenance_plan_id',
        'corrective_request_id',
        'assigned_user_id',
        'opened_by_user_id',
        'closed_by_user_id',
        'order_number',
        'title',
        'description',
        'maintenance_type',
        'priority',
        'status',
        'scheduled_at',
        'due_at',
        'started_at',
        'completed_at',
        'estimated_duration_minutes',
        'actual_duration_minutes',
        'downtime_minutes',
        'labor_cost',
        'parts_cost',
        'external_service_cost',
        'total_cost',
        'cost_center',
        'reopened_at',
        'observations',
        'resolution_summary',
        'sla_response_deadline_at',
        'sla_resolution_deadline_at',
        'first_response_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'maintenance_type' => MaintenanceType::class,
            'priority' => MaintenancePriority::class,
            'status' => MaintenanceOrderStatus::class,
            'scheduled_at' => 'datetime',
            'due_at' => 'datetime',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
            'estimated_duration_minutes' => 'integer',
            'actual_duration_minutes' => 'integer',
            'downtime_minutes' => 'integer',
            'labor_cost' => 'decimal:2',
            'parts_cost' => 'decimal:2',
            'external_service_cost' => 'decimal:2',
            'total_cost' => 'decimal:2',
            'reopened_at' => 'datetime',
            'sla_response_deadline_at' => 'datetime',
            'sla_resolution_deadline_at' => 'datetime',
            'first_response_at' => 'datetime',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(MaintenancePlan::class, 'maintenance_plan_id');
    }

    public function correctiveRequest(): BelongsTo
    {
        return $this->belongsTo(CorrectiveRequest::class);
    }

    public function assignedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_user_id');
    }

    public function openedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'opened_by_user_id');
    }

    public function closedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by_user_id');
    }

    public function checklistItems(): HasMany
    {
        return $this->hasMany(MaintenanceChecklistItem::class)->orderBy('position');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(MaintenanceAttachment::class);
    }

    public function parts(): HasMany
    {
        return $this->hasMany(MaintenanceOrderPart::class);
    }

    public function histories(): HasMany
    {
        return $this->hasMany(MaintenanceHistory::class);
    }

    public function alerts(): HasMany
    {
        return $this->hasMany(Alert::class);
    }

    public function hasPendingRequiredChecklistItems(): bool
    {
        return $this->checklistItems()
            ->where('is_required', true)
            ->where('is_checked', false)
            ->exists();
    }

    public function hasRequiredPhotoEvidence(): bool
    {
        $requiredPhotoItemsCount = $this->checklistItems()
            ->where('is_required', true)
            ->where('input_type', ChecklistInputType::PHOTO_REQUIRED->value)
            ->count();

        if ($requiredPhotoItemsCount === 0) {
            return true;
        }

        $attachedImagesCount = $this->attachments()
            ->where('type', AttachmentType::IMAGE->value)
            ->count();

        return $attachedImagesCount >= $requiredPhotoItemsCount;
    }

    public function recalculateTotalCost(): void
    {
        $this->forceFill([
            'parts_cost' => $this->parts()->sum('total_cost'),
            'total_cost' => (float) $this->labor_cost + (float) $this->parts()->sum('total_cost') + (float) $this->external_service_cost,
        ])->save();
    }
}
