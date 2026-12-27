<?php

namespace App\Http\Requests\Admin;

use App\Models\TerminationRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for reviewing (approving/rejecting) a termination request.
 */
class ReviewTerminationRequest extends FormRequest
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
            'decision' => ['required', Rule::in(TerminationRequest::STATUSES)],
            'decision_reason' => ['nullable', 'string', 'max:1000'],
            'effective_termination_date' => ['nullable', 'date'],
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
            'decision.in' => 'The decision must be one of: ' . implode(', ', TerminationRequest::STATUSES),
        ];
    }
}
