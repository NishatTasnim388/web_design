<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

/**
 * Checks the Register form on the server before a customer account is created.
 * If a rule fails, Laravel sends back a 422 response with an error message for each field.
 */
class RegisterRequest extends FormRequest
{
    /** Anyone (a visitor) may register. */
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'phone' => ['required', 'string', 'regex:/^01[3-9]\d{8}$/'], // Bangladeshi mobile number
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ];
    }

    public function messages(): array
    {
        return [
            'email.unique' => 'An account with this email already exists.',
            'phone.regex' => 'Enter a valid mobile number, for example 01712345678.',
            'password.confirmed' => 'The two passwords do not match.',
        ];
    }
}
