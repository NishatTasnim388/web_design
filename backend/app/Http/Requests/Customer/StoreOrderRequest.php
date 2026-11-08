<?php

namespace App\Http\Requests\Customer;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Checks the Place Order form before the controller runs.
 * If a rule fails, Laravel returns 422 with the error messages automatically.
 */
class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        // The route already allows only logged-in customers (auth:sanctum + role:customer).
        return true;
    }

    public function rules(): array
    {
        return [
            // The service must exist AND be active (a hidden service cannot be ordered).
            'service_id' => ['required', 'integer', Rule::exists('services', 'id')->where('is_active', true)],
            'requirements' => ['required', 'string', 'min:20', 'max:5000'],
            'reference_links' => ['nullable', 'string', 'max:2000'],
            'budget_idea' => ['nullable', 'string', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'service_id.required' => 'Please choose a service.',
            'service_id.exists' => 'This service is not available. Please choose another one.',
            'requirements.required' => 'Please describe the website you need.',
            'requirements.min' => 'Please write at least 20 characters so we understand what you need.',
        ];
    }
}
