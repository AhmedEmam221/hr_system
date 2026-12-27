<?php

namespace App\Http\Requests\Admin;

use App\Models\WarningRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for reviewing (approving/rejecting) a warning request.
 */
class ReviewWarningRequest extends FormRequest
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
            'decision' => ['required', Rule::in(WarningRequest::STATUSES)],
            'decision_reason' => ['nullable', 'string', 'max:1000'],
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
            'decision.in' => 'The decision must be one of: ' . implode(', ', WarningRequest::STATUSES),
        ];
    }
}
