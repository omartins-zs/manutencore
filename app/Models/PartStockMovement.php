<?php

namespace App\Models;

use App\Enums\PartMovementType;
use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PartStockMovement extends Model
{
    use BelongsToCompany, HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'company_id',
        'part_id',
        'movement_type',
        'quantity',
        'unit_cost',
        'reason',
        'related_order_id',
        'performed_by_user_id',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'movement_type' => PartMovementType::class,
            'quantity' => 'decimal:2',
            'unit_cost' => 'decimal:2',
            'created_at' => 'datetime',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function part(): BelongsTo
    {
        return $this->belongsTo(Part::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(MaintenanceOrder::class, 'related_order_id');
    }

    public function performedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'performed_by_user_id');
    }
}
