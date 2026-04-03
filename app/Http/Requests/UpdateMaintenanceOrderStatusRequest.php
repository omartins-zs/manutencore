<?php

namespace App\Http\Requests;

use App\Enums\ChecklistInputType;
use App\Enums\MaintenanceOrderStatus;
use App\Models\MaintenanceOrder;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMaintenanceOrderStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var MaintenanceOrder $maintenanceOrder */
        $maintenanceOrder = $this->route('maintenance_order');

        return $this->user()?->can('update', $maintenanceOrder) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status' => [
                'required',
                Rule::enum(MaintenanceOrderStatus::class),
            ],
            'observations' => ['nullable', 'string', 'max:1000'],
            'reopen_reason' => ['nullable', 'string', 'max:1000'],
            'resolution_summary' => ['nullable', 'string', 'max:2000'],
            'checklist_items' => ['nullable', 'array'],
            'checklist_items.*.id' => ['nullable', 'integer'],
            'checklist_items.*.item' => ['required_with:checklist_items', 'string', 'max:255'],
            'checklist_items.*.input_type' => ['nullable', Rule::enum(ChecklistInputType::class)],
            'checklist_items.*.is_required' => ['nullable', 'boolean'],
            'checklist_items.*.is_checked' => ['nullable', 'boolean'],
            'checklist_items.*.notes' => ['nullable', 'string', 'max:500'],
        ];
    }
}
