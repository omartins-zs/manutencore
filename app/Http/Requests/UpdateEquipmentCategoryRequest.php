<?php

namespace App\Http\Requests;

use App\Models\EquipmentCategory;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateEquipmentCategoryRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        /** @var EquipmentCategory $equipmentCategory */
        $equipmentCategory = $this->route('equipment_category');

        return $this->user()?->can('update', $equipmentCategory) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var EquipmentCategory $equipmentCategory */
        $equipmentCategory = $this->route('equipment_category');
        $companyId = $this->user()?->company_id;

        return [
            'name' => [
                'required',
                'string',
                'max:150',
                Rule::unique('equipment_categories', 'name')
                    ->ignore($equipmentCategory)
                    ->where(fn ($query) => $query
                        ->where('company_id', $companyId)
                        ->whereNull('deleted_at')),
            ],
            'description' => ['nullable', 'string', 'max:1000'],
            'color' => ['nullable', 'string', 'max:20'],
            'icon' => ['nullable', 'string', 'max:100'],
        ];
    }
}
