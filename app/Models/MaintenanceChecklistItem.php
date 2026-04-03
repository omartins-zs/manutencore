<?php

namespace App\Models;

use App\Enums\ChecklistInputType;
use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $company_id
 * @property int $maintenance_order_id
 * @property int|null $checklist_template_item_id
 * @property int|null $checked_by_user_id
 * @property string $item
 * @property ChecklistInputType $input_type
 * @property bool $is_required
 * @property bool $is_checked
 * @property string|null $notes
 * @property string|null $response_value
 * @property int $position
 * @property Carbon|null $checked_at
 * @property-read MaintenanceOrder|null $order
 */
class MaintenanceChecklistItem extends Model
{
    use BelongsToCompany, HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'company_id',
        'maintenance_order_id',
        'checklist_template_item_id',
        'checked_by_user_id',
        'item',
        'input_type',
        'is_required',
        'is_checked',
        'notes',
        'response_value',
        'position',
        'checked_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'input_type' => ChecklistInputType::class,
            'is_required' => 'boolean',
            'is_checked' => 'boolean',
            'checked_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(MaintenanceOrder::class, 'maintenance_order_id');
    }

    public function checkedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'checked_by_user_id');
    }

    public function templateItem(): BelongsTo
    {
        return $this->belongsTo(ChecklistTemplateItem::class, 'checklist_template_item_id');
    }
}
