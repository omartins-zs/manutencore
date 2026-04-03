<?php

namespace App\Models;

use App\Enums\AttachmentType;
use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $company_id
 * @property int $maintenance_order_id
 * @property int|null $equipment_id
 * @property int|null $maintenance_plan_id
 * @property int|null $uploaded_by_user_id
 * @property string $file_name
 * @property string|null $original_name
 * @property string $file_path
 * @property string|null $mime_type
 * @property int $size_bytes
 * @property AttachmentType $type
 * @property-read MaintenanceOrder|null $order
 */
class MaintenanceAttachment extends Model
{
    use BelongsToCompany, HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'company_id',
        'maintenance_order_id',
        'maintenance_plan_id',
        'equipment_id',
        'uploaded_by_user_id',
        'file_name',
        'original_name',
        'file_path',
        'mime_type',
        'size_bytes',
        'type',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => AttachmentType::class,
            'size_bytes' => 'integer',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(MaintenanceOrder::class, 'maintenance_order_id');
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(MaintenancePlan::class, 'maintenance_plan_id');
    }

    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by_user_id');
    }
}
