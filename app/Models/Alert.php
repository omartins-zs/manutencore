<?php

namespace App\Models;

use App\Enums\AlertLevel;
use App\Enums\AlertType;
use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $company_id
 * @property int|null $maintenance_order_id
 * @property int|null $equipment_id
 * @property AlertType $type
 * @property AlertLevel $level
 * @property string $title
 * @property string $message
 * @property array<string, mixed>|null $metadata
 * @property bool $is_read
 * @property Carbon|null $sent_at
 * @property Carbon|null $read_at
 * @property Carbon|null $created_at
 * @property-read MaintenanceOrder|null $order
 * @property-read Equipment|null $equipment
 */
class Alert extends Model
{
    use BelongsToCompany, HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'company_id',
        'maintenance_order_id',
        'equipment_id',
        'type',
        'level',
        'title',
        'message',
        'metadata',
        'sent_at',
        'read_at',
        'is_read',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => AlertType::class,
            'level' => AlertLevel::class,
            'metadata' => 'array',
            'is_read' => 'boolean',
            'sent_at' => 'datetime',
            'read_at' => 'datetime',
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
}
