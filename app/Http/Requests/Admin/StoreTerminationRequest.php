<?php

namespace App\Http\Requests\Admin;

use App\Models\TerminationRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for submitting a termination request.
 */
class StoreTerminationRequest extends FormRequest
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
            'target_user_id' => ['required', 'exists:users,id'],
            'track_id' => ['nullable', 'exists:tracks,id'],
            'reason' => ['required', 'string', 'max:1000'],
            'evidence_summary' => ['nullable', 'string', 'max:2000'],
            'requested_effective_date' => ['nullable', 'date'],
        ];
    }
}
