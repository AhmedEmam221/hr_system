<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for creating a new track.
 */
class StoreTrackRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:255', Rule::unique('tracks', 'name')],
            'slug' => ['required', 'string', 'max:255', 'alpha_dash', Rule::unique('tracks', 'slug')],
            'description' => ['nullable', 'string', 'max:1000'],
            'category' => ['required', 'string', 'in:technical,operational,hr,management'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
