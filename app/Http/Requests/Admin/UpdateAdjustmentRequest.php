<?php

namespace App\Http\Requests\Admin;

use App\Models\MemberAdjustment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for updating an adjustment.
 */
class UpdateAdjustmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array|string>
     */
    public function rules(): array
    {
        return [
            'type' => ['sometimes', 'required', Rule::in(MemberAdjustment::TYPES)],
            'points' => ['sometimes', 'required', 'numeric', 'min:0'],
            'reason' => ['sometimes', 'required', 'string', 'max:1000'],
            'effective_date' => ['sometimes', 'required', 'date'],
        ];
    }
}
