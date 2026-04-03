<?php

namespace App\Http\Requests;

use App\Enums\ImpactLevel;
use App\Models\CorrectiveRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCorrectiveRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', CorrectiveRequest::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $companyId = $this->user()?->company_id;

        return [
            'equipment_id' => ['nullable', Rule::exists('equipments', 'id')->where(fn ($query) => $query->where('company_id', $companyId)->whereNull('deleted_at'))],
            'requester_name' => ['nullable', 'string', 'max:255'],
            'requester_phone' => ['nullable', 'string', 'max:30'],
            'issue_description' => ['required', 'string'],
            'impact_level' => ['required', Rule::enum(ImpactLevel::class)],
            'occurrence_at' => ['nullable', 'date'],
        ];
    }
}
