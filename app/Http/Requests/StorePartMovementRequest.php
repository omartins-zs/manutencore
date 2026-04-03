<?php

namespace App\Http\Requests;

use App\Enums\PartMovementType;
use App\Models\Part;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePartMovementRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Part|null $part */
        $part = $this->route('part');

        return $part ? ($this->user()?->can('adjustStock', $part) ?? false) : false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'movement_type' => ['required', Rule::enum(PartMovementType::class)],
            'quantity' => ['required', 'numeric', 'gt:0'],
            'unit_cost' => ['nullable', 'numeric', 'min:0'],
            'reason' => ['nullable', 'string'],
        ];
    }
}
