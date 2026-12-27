<?php

namespace App\Http\Requests\Admin;

use App\Models\Meeting;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for updating an existing meeting.
 */
class UpdateMeetingRequest extends FormRequest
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
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'track_id' => ['nullable', 'exists:tracks,id'],
            'starts_at' => ['sometimes', 'required', 'date'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
            'location' => ['nullable', 'string', 'max:255'],
            'meeting_link' => ['nullable', 'url', 'max:500'],
            'organizer_id' => ['sometimes', 'required', 'exists:users,id'],
            'agenda' => ['nullable', 'string', 'max:2000'],
            'status' => ['sometimes', 'required', Rule::in(Meeting::STATUSES)],
            'notes' => ['nullable', 'string', 'max:2000'],
            'outcome' => ['nullable', 'string', 'max:2000'],
            'follow_up_actions' => ['nullable', 'string', 'max:2000'],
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
            'ends_at.after' => 'The end time must be after the start time.',
            'status.in' => 'The selected status is invalid.',
        ];
    }
}
