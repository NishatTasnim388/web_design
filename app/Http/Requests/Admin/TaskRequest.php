<?php

namespace App\Http\Requests\Admin;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The admin's task form: create a task (POST) or edit one (PUT). Plan Day 28-29.
 * Every task is given to exactly one ACTIVE team member.
 */
class TaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // the route already allows only the admin
    }

    public function rules(): array
    {
        // A new task must be due today or later; an existing task may keep an older date.
        $dueDate = ['required', 'date'];
        if ($this->isMethod('post')) {
            $dueDate[] = 'after_or_equal:today';
        }

        return [
            'title' => ['required', 'string', 'max:150'],
            'description' => ['required', 'string', 'max:5000'],
            'due_date' => $dueDate,
            // Must be a team member whose account is active (not a customer, not the admin).
            'assigned_to' => [
                'required',
                Rule::exists('users', 'id')
                    ->where('role', User::ROLE_TEAM_MEMBER)
                    ->where('status', 'active'),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'assigned_to.required' => 'Please choose a team member.',
            'assigned_to.exists' => 'Please choose an active team member.',
            'due_date.after_or_equal' => 'The due date cannot be in the past.',
        ];
    }
}
