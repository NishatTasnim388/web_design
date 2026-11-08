<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * The admin approves an order by proposing a price and a deadline (requirement 6.3).
 */
class ApproveOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // the route already allows only the admin
    }

    public function rules(): array
    {
        return [
            'price' => ['required', 'numeric', 'min:1', 'max:99999999'],
            'deadline' => ['required', 'date', 'after:today'],
        ];
    }

    public function messages(): array
    {
        return [
            'price.required' => 'Please enter a price.',
            'price.min' => 'The price must be more than 0.',
            'deadline.required' => 'Please choose a deadline.',
            'deadline.after' => 'The deadline must be a future date.',
        ];
    }
}
