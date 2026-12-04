<?php

namespace App\Http\Requests\Team;

use App\Models\Task;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** A team member updates his or her own task (plan Day 30). */
class UpdateTaskProgressRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // the controller checks that the task belongs to this member
    }

    public function rules(): array
    {
        return [
            // Only To Do or In Progress here; "Submitted" comes with the work submission (Week 7).
            'status' => ['required', Rule::in(Task::MEMBER_STATUSES)],
            'progress' => ['required', 'integer', 'min:0', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'progress.min' => 'Progress must be between 0 and 100.',
            'progress.max' => 'Progress must be between 0 and 100.',
        ];
    }
}
