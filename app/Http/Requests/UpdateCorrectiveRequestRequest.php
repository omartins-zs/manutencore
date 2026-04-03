<?php

namespace App\Http\Requests;

use App\Enums\CorrectiveRequestStatus;
use App\Enums\ImpactLevel;
use App\Models\CorrectiveRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCorrectiveRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var CorrectiveRequest|null $correctiveRequest */
        $correctiveRequest = $this->route('corrective_request');

        return $correctiveRequest ? ($this->user()?->can('update', $correctiveRequest) ?? false) : false;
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
            'status' => ['required', Rule::enum(CorrectiveRequestStatus::class)],
            'occurrence_at' => ['nullable', 'date'],
        ];
    }
}
