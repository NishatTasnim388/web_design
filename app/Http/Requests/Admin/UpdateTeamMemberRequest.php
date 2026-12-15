<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/** The admin's "Edit team member" form. The password is optional: empty means "keep the old one". */
class UpdateTeamMemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // the route already allows only the admin
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            // unique, but this member's own email is allowed (ignore)
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($this->route('user')->id)],
            'phone' => ['required', 'string', 'regex:/^01[3-9]\d{8}$/'],
            'skill' => ['nullable', 'string', 'max:100'],
            'password' => ['nullable', Password::min(8)->letters()->numbers()],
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
