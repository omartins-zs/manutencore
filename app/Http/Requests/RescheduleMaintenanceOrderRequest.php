<?php

namespace App\Http\Requests;

use App\Models\MaintenanceOrder;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RescheduleMaintenanceOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var MaintenanceOrder|null $maintenanceOrder */
        $maintenanceOrder = $this->route('maintenance_order');

        return $maintenanceOrder ? ($this->user()?->can('update', $maintenanceOrder) ?? false) : false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $companyId = $this->user()?->company_id;

        return [
            'assigned_user_id' => [
                'nullable',
                Rule::exists('users', 'id')->where('company_id', $companyId),
            ],
            'scheduled_at' => ['required', 'date'],
            'estimated_duration_minutes' => ['nullable', 'integer', 'min:1', 'max:1440'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
