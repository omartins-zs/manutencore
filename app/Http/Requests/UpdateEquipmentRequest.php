<?php

namespace App\Http\Requests;

use App\Enums\CriticalityLevel;
use App\Enums\EquipmentStatus;
use App\Models\Equipment;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateEquipmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Equipment $equipment */
        $equipment = $this->route('equipment');

        return $this->user()?->can('update', $equipment) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Equipment $equipment */
        $equipment = $this->route('equipment');
        $companyId = $this->user()?->company_id;

        return [
            'name' => ['required', 'string', 'max:255'],
            'code' => [
                'required',
                'string',
                'max:100',
                Rule::unique('equipments', 'code')
                    ->ignore($equipment)
                    ->where(fn ($query) => $query
                        ->where('company_id', $companyId)
                        ->whereNull('deleted_at')),
            ],
            'equipment_category_id' => [
                'nullable',
                Rule::exists('equipment_categories', 'id')
                    ->where(fn ($query) => $query
                        ->where('company_id', $companyId)
                        ->whereNull('deleted_at')),
            ],
            'serial_number' => ['nullable', 'string', 'max:150'],
            'brand' => ['nullable', 'string', 'max:150'],
            'model' => ['nullable', 'string', 'max:150'],
            'location' => ['nullable', 'string', 'max:255'],
            'sector' => ['nullable', 'string', 'max:150'],
            'status' => ['required', Rule::enum(EquipmentStatus::class)],
            'acquisition_date' => ['nullable', 'date'],
            'warranty_end_date' => ['nullable', 'date', 'after_or_equal:acquisition_date'],
            'criticality_level' => ['nullable', Rule::enum(CriticalityLevel::class)],
            'cost_center' => ['nullable', 'string', 'max:120'],
            'responsible_user_id' => [
                'nullable',
                Rule::exists('users', 'id')->where('company_id', $companyId),
            ],
            'notes' => ['nullable', 'string', 'max:3000'],
            'total_usage_hours' => ['nullable', 'integer', 'min:0'],
        ];
    }
}
