<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/** The admin gives the customer the final website link or the link to the project files (plan Day 35). */
class DeliverOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // the route already allows only the admin
    }

    public function rules(): array
    {
        return [
            'delivery_link' => ['required', 'url', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'delivery_link.required' => 'Please add the link to the final website or the project files.',
            'delivery_link.url' => 'The delivery link must be a full web address, for example https://drive.google.com/...',
        ];
    }
}
