<?php

namespace App\Http\Requests;

use App\Enums\ChecklistInputType;
use App\Enums\MaintenanceOrderStatus;
use App\Enums\MaintenancePriority;
use App\Enums\MaintenanceType;
use App\Models\MaintenanceOrder;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMaintenanceOrderRequest extends FormRequest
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
        $companyId = $this->user()?->company_id;

        return [
            'equipment_id' => [
                'required',
                Rule::exists('equipments', 'id')
                    ->where(fn ($query) => $query
                        ->where('company_id', $companyId)
                        ->whereNull('deleted_at')),
            ],
            'maintenance_plan_id' => [
                'nullable',
                Rule::exists('maintenance_plans', 'id')
                    ->where(fn ($query) => $query
                        ->where('company_id', $companyId)
                        ->whereNull('deleted_at')),
            ],
            'assigned_user_id' => [
                'nullable',
                Rule::exists('users', 'id')->where('company_id', $companyId),
            ],
            'status' => ['required', Rule::enum(MaintenanceOrderStatus::class)],
            'title' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'maintenance_type' => ['nullable', Rule::enum(MaintenanceType::class)],
            'priority' => ['nullable', Rule::enum(MaintenancePriority::class)],
            'scheduled_at' => ['required', 'date'],
            'due_at' => ['nullable', 'date'],
            'estimated_duration_minutes' => ['nullable', 'integer', 'min:0'],
            'cost_center' => ['nullable', 'string', 'max:255'],
            'observations' => ['nullable', 'string', 'max:1000'],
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
