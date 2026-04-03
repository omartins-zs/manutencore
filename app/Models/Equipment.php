<?php

namespace App\Models;

use App\Enums\CriticalityLevel;
use App\Enums\EquipmentStatus;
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
 * @property int|null $equipment_category_id
 * @property int|null $responsible_user_id
 * @property string $name
 * @property string $code
 * @property string|null $location
 * @property EquipmentStatus $status
 * @property CriticalityLevel|null $criticality_level
 * @property Carbon|null $last_maintenance_at
 * @property-read EquipmentCategory|null $category
 * @property-read User|null $responsible
 */
class Equipment extends Model
{
    use BelongsToCompany, HasFactory, SoftDeletes;

    protected $table = 'equipments';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'company_id',
        'equipment_category_id',
        'responsible_user_id',
        'name',
        'code',
        'serial_number',
        'brand',
        'model',
        'location',
        'sector',
        'status',
        'acquisition_date',
        'warranty_end_date',
        'criticality_level',
        'cost_center',
        'qr_code',
        'notes',
        'total_usage_hours',
        'last_maintenance_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => EquipmentStatus::class,
            'acquisition_date' => 'date',
            'warranty_end_date' => 'date',
            'criticality_level' => CriticalityLevel::class,
            'last_maintenance_at' => 'datetime',
            'total_usage_hours' => 'integer',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(EquipmentCategory::class, 'equipment_category_id');
    }

    public function responsible(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responsible_user_id');
    }

    public function maintenancePlans(): HasMany
    {
        return $this->hasMany(MaintenancePlan::class);
    }

    public function maintenanceOrders(): HasMany
    {
        return $this->hasMany(MaintenanceOrder::class);
    }

    public function maintenanceAttachments(): HasMany
    {
        return $this->hasMany(MaintenanceAttachment::class);
    }

    public function histories(): HasMany
    {
        return $this->hasMany(MaintenanceHistory::class);
    }

    public function alerts(): HasMany
    {
        return $this->hasMany(Alert::class);
    }

    public function correctiveRequests(): HasMany
    {
        return $this->hasMany(CorrectiveRequest::class);
    }
}
