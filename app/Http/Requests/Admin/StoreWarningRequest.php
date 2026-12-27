<?php

namespace App\Http\Requests\Admin;

use App\Models\WarningRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for submitting a warning request.
 */
class StoreWarningRequest extends FormRequest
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
            'track_id' => ['required', 'exists:tracks,id'],
            'reason' => ['required', 'string', 'max:1000'],
        ];
    }
}
