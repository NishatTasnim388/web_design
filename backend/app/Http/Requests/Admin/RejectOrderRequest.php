<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * The admin rejects an order. A reason is required so the customer knows why.
 */
class RejectOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // the route already allows only the admin
    }

    public function rules(): array
    {
        return [
            'rejection_reason' => ['required', 'string', 'min:5', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'rejection_reason.required' => 'Please tell the customer why the order is rejected.',
            'rejection_reason.min' => 'Please write a little more (at least 5 characters).',
        ];
    }
}
