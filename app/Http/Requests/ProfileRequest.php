<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** The "My profile" form: only name and phone (the email and the role cannot be changed here). */
class ProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // the route already needs a logged-in user
    }

    public function rules(): array
    {
        // A customer must have a phone number (same rule as Register). The admin and team members may leave it empty.
        $phone = $this->user()->isCustomer() ? ['required'] : ['nullable'];
        $phone[] = 'string';
        $phone[] = 'regex:/^01[3-9]\d{8}$/';

        return [
            'name' => ['required', 'string', 'max:100'],
            'phone' => $phone,
        ];
    }

    public function messages(): array
    {
        return ['phone.regex' => 'Enter a valid mobile number, for example 01712345678.'];
    }
}
