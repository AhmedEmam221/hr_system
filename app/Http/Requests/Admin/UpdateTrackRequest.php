<?php

namespace App\Http\Requests\Admin;

use App\Models\Track;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for updating an existing track.
 */
class UpdateTrackRequest extends FormRequest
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
        $track = $this->route('track');

        return [
            'name' => ['required', 'string', 'max:255', Rule::unique('tracks', 'name')->ignore($track->id)],
            'slug' => ['required', 'string', 'max:255', 'alpha_dash', Rule::unique('tracks', 'slug')->ignore($track->id)],
            'description' => ['nullable', 'string', 'max:1000'],
            'category' => ['required', 'string', 'in:technical,operational,hr,management'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
