<?php

namespace App\Models;

use App\Enums\MaintenancePeriodicity;
use App\Enums\MaintenancePriority;
use App\Enums\MaintenanceType;
use App\Models\Concerns\BelongsToCompany;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property int $company_id
 * @property int $equipment_id
 * @property int|null $responsible_user_id
 * @property string $name
 * @property MaintenanceType $maintenance_type
 * @property MaintenancePeriodicity $periodicity
 * @property MaintenancePriority $priority
 * @property array<int, array<string, mixed>>|null $checklist_template
 * @property CarbonInterface|null $next_due_at
 * @property CarbonInterface|null $starts_at
 * @property bool $is_active
 * @property-read Equipment|null $equipment
 * @property-read User|null $responsible
 */
class MaintenancePlan extends Model
{
    use BelongsToCompany, HasFactory, SoftDeletes;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'company_id',
        'equipment_id',
        'responsible_user_id',
        'checklist_template_id',
        'name',
        'maintenance_type',
        'description',
        'periodicity',
        'frequency_interval',
        'checklist_template',
        'next_due_at',
        'last_run_at',
        'starts_at',
        'estimated_duration_minutes',
        'priority',
        'auto_generate_orders',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'maintenance_type' => MaintenanceType::class,
            'periodicity' => MaintenancePeriodicity::class,
            'checklist_template' => 'array',
            'frequency_interval' => 'integer',
            'next_due_at' => 'datetime',
            'last_run_at' => 'datetime',
            'starts_at' => 'datetime',
            'estimated_duration_minutes' => 'integer',
            'priority' => MaintenancePriority::class,
            'auto_generate_orders' => 'boolean',
            'is_active' => 'boolean',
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

    public function responsible(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responsible_user_id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(MaintenanceOrder::class);
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(MaintenanceAttachment::class);
    }

    public function checklistTemplateModel(): BelongsTo
    {
        return $this->belongsTo(ChecklistTemplate::class, 'checklist_template_id');
    }
}
