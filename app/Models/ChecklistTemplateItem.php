<?php

namespace App\Models;

use App\Enums\ChecklistInputType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ChecklistTemplateItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'checklist_template_id',
        'title',
        'description',
        'sort_order',
        'is_required',
        'input_type',
    ];

    protected function casts(): array
    {
        return [
            'is_required' => 'boolean',
            'input_type' => ChecklistInputType::class,
        ];
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(ChecklistTemplate::class, 'checklist_template_id');
    }

    public function orderResponses(): HasMany
    {
        return $this->hasMany(MaintenanceChecklistItem::class);
    }
}
