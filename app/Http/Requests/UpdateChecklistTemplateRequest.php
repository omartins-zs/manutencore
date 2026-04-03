<?php

namespace App\Http\Requests;

use App\Enums\ChecklistInputType;
use App\Enums\MaintenanceType;
use App\Models\ChecklistTemplate;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateChecklistTemplateRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var ChecklistTemplate|null $template */
        $template = $this->route('checklist_template');

        return $template ? ($this->user()?->can('update', $template) ?? false) : false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'maintenance_type' => ['required', Rule::enum(MaintenanceType::class)],
            'is_active' => ['sometimes', 'boolean'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => ['nullable', 'integer'],
            'items.*.title' => ['required', 'string', 'max:255'],
            'items.*.description' => ['nullable', 'string'],
            'items.*.is_required' => ['nullable', 'boolean'],
            'items.*.input_type' => ['required', Rule::enum(ChecklistInputType::class)],
        ];
    }
}
