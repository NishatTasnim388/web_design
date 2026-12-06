<?php

namespace App\Http\Requests\Customer;

use Illuminate\Foundation\Http\FormRequest;

/** The customer asks for changes after seeing the preview (plan Day 33). */
class RequestRevisionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // the controller checks that the order belongs to this customer
    }

    public function rules(): array
    {
        return [
            'comments' => ['required', 'string', 'min:10', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'comments.required' => 'Please write what you want us to change.',
            'comments.min' => 'Please explain the changes in a little more detail (at least 10 characters).',
        ];
    }
}
