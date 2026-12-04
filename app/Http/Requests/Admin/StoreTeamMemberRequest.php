<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

/** The admin's "Add team member" form (plan Day 26). */
class StoreTeamMemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // the route already allows only the admin
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'phone' => ['required', 'string', 'regex:/^01[3-9]\d{8}$/'],
            'skill' => ['nullable', 'string', 'max:100'],
            // The first password; the admin tells it to the team member.
            'password' => ['required', Password::min(8)->letters()->numbers()],
        ];
    }

    public function messages(): array
    {
        return [
            'email.unique' => 'An account with this email already exists.',
            'phone.regex' => 'Enter a valid mobile number, for example 01712345678.',
        ];
    }
}
