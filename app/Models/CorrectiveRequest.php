<?php

namespace App\Models;

use App\Enums\CorrectiveRequestStatus;
use App\Enums\ImpactLevel;
use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property ImpactLevel $impact_level
 * @property CorrectiveRequestStatus $status
 */
class CorrectiveRequest extends Model
{
    use BelongsToCompany, HasFactory;

    protected $fillable = [
        'company_id',
        'equipment_id',
        'maintenance_order_id',
        'created_by_user_id',
        'requester_name',
        'requester_phone',
        'issue_description',
        'impact_level',
        'status',
        'occurrence_at',
    ];

    protected function casts(): array
    {
        return [
            'impact_level' => ImpactLevel::class,
            'status' => CorrectiveRequestStatus::class,
            'occurrence_at' => 'datetime',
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

    public function maintenanceOrder(): BelongsTo
    {
        return $this->belongsTo(MaintenanceOrder::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }
}
