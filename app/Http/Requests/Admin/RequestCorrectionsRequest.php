<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/** The admin sends a submitted task back to the team member with a note about what to fix (plan Day 32). */
class RequestCorrectionsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // the route already allows only the admin
    }

    public function rules(): array
    {
        return [
            'correction_note' => ['required', 'string', 'min:5', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'correction_note.required' => 'Please write what must be corrected.',
            'correction_note.min' => 'The note is too short. Please write at least 5 characters.',
        ];
    }
}
