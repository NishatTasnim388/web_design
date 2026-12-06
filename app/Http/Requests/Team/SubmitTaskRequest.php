<?php

namespace App\Http\Requests\Team;

use Illuminate\Foundation\Http\FormRequest;

/** A team member hands in a finished task: a short note and a link to the work (plan Day 31). */
class SubmitTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // the controller checks that the task belongs to this member
    }

    public function rules(): array
    {
        return [
            'note' => ['required', 'string', 'min:5', 'max:2000'],
            // The work lives somewhere else (Google Drive, GitHub, a test site), so we store only its link.
            'work_link' => ['required', 'url', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'note.required' => 'Please write a short note about what you did.',
            'note.min' => 'The note is too short. Please write at least 5 characters.',
            'work_link.required' => 'Please add the link to your finished work.',
            'work_link.url' => 'The work link must be a full web address, for example https://drive.google.com/...',
        ];
    }
}
