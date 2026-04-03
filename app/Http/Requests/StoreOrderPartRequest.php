<?php

namespace App\Http\Requests;

use App\Models\MaintenanceOrder;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreOrderPartRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var MaintenanceOrder|null $order */
        $order = $this->route('maintenance_order');

        return $order ? ($this->user()?->can('update', $order) ?? false) : false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $companyId = $this->user()?->company_id;

        return [
            'part_id' => ['required', Rule::exists('parts', 'id')->where(fn ($query) => $query->where('company_id', $companyId)->whereNull('deleted_at'))],
            'quantity' => ['required', 'numeric', 'gt:0'],
            'unit_cost' => ['nullable', 'numeric', 'min:0'],
            'reason' => ['nullable', 'string'],
        ];
    }
}
