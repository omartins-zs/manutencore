<?php

namespace App\Http\Requests;

use App\Models\Company;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCompanySettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Company|null $company */
        $company = $this->route('company');

        return $company ? ($this->user()?->can('update', $company) ?? false) : false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $companyId = $this->user()?->company_id;

        return [
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', Rule::unique('companies', 'slug')->ignore($companyId)],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['required', 'email', 'max:255'],
            'segment' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string'],
            'timezone' => ['required', 'timezone'],
            'is_active' => ['sometimes', 'boolean'],
            'settings.alert_days_ahead' => ['nullable', 'integer', 'min:1', 'max:60'],
            'settings.warranty_alert_days' => ['nullable', 'integer', 'min:1', 'max:180'],
            'settings.critical_maintenance_gap_days' => ['nullable', 'integer', 'min:1', 'max:365'],
            'settings.require_checklist_completion' => ['nullable', 'boolean'],
            'settings.default_cost_hour' => ['nullable', 'numeric', 'min:0'],
            'settings.brand_primary' => ['nullable', 'string', 'max:20'],
            'settings.initial_technicians' => ['nullable', 'integer', 'min:0', 'max:100'],
            'settings.equipment_types' => ['nullable', 'array'],
            'settings.equipment_types.*' => ['string', 'max:50'],
            'settings.maintenance_policy.auto_generate_orders' => ['nullable', 'boolean'],
            'settings.maintenance_policy.require_checklist_completion' => ['nullable', 'boolean'],
            'settings.maintenance_policy.default_priority' => ['nullable', Rule::in(['low', 'medium', 'high', 'critical'])],
            'settings.schedule.conflict_buffer_minutes' => ['nullable', 'integer', 'min:0', 'max:240'],
            'settings.sla.low.response_hours' => ['nullable', 'integer', 'min:1', 'max:720'],
            'settings.sla.low.resolution_hours' => ['nullable', 'integer', 'min:1', 'max:720'],
            'settings.sla.medium.response_hours' => ['nullable', 'integer', 'min:1', 'max:720'],
            'settings.sla.medium.resolution_hours' => ['nullable', 'integer', 'min:1', 'max:720'],
            'settings.sla.high.response_hours' => ['nullable', 'integer', 'min:1', 'max:720'],
            'settings.sla.high.resolution_hours' => ['nullable', 'integer', 'min:1', 'max:720'],
            'settings.sla.critical.response_hours' => ['nullable', 'integer', 'min:1', 'max:720'],
            'settings.sla.critical.resolution_hours' => ['nullable', 'integer', 'min:1', 'max:720'],
        ];
    }
}
