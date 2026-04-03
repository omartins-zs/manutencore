<?php

namespace App\Http\Requests;

use App\Enums\ChecklistInputType;
use App\Enums\MaintenancePeriodicity;
use App\Models\MaintenancePlan;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMaintenancePlanRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var MaintenancePlan $maintenancePlan */
        $maintenancePlan = $this->route('maintenance_plan');

        return $this->user()?->can('update', $maintenancePlan) ?? false;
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
            'name' => ['required', 'string', 'max:255'],
            'periodicity' => ['required', Rule::enum(MaintenancePeriodicity::class)],
            'responsible_user_id' => [
                'nullable',
                Rule::exists('users', 'id')->where('company_id', $companyId),
            ],
            'starts_at' => ['nullable', 'date'],
            'next_due_at' => ['nullable', 'date'],
            'is_active' => ['sometimes', 'boolean'],
            'checklist_template' => ['required', 'array', 'min:1'],
            'checklist_template.*.item' => ['required', 'string', 'max:255'],
            'checklist_template.*.is_required' => ['nullable', 'boolean'],
            'checklist_template.*.input_type' => ['nullable', Rule::enum(ChecklistInputType::class)],
        ];
    }
}
