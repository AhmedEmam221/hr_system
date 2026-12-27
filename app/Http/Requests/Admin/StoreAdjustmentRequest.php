<?php

namespace App\Http\Requests\Admin;

use App\Models\MemberAdjustment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for creating a bonus or minus adjustment.
 */
class StoreAdjustmentRequest extends FormRequest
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
            'user_id' => ['required', 'exists:users,id'],
            'track_id' => ['required', 'exists:tracks,id'],
            'type' => ['required', Rule::in(MemberAdjustment::TYPES)],
            'points' => ['required', 'numeric', 'min:0'],
            'reason' => ['required', 'string', 'max:1000'],
            'effective_date' => ['required', 'date'],
            'session_id' => ['nullable', 'exists:sessions,id'],
        ];
    }

    /**
     * Get custom error messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'type.in' => 'The adjustment type must be either bonus or minus.',
            'points.min' => 'Points must be a positive number.',
            'reason.required' => 'A meaningful reason is required for adjustments.',
        ];
    }
}
