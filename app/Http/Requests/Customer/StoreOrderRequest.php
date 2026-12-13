<?php

namespace App\Http\Requests\Customer;

use App\Models\OrderAttachment;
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
        // The route already allows only logged-in customers (auth + role:customer).
        return true;
    }

    public function rules(): array
    {
        return [
            // The service must exist AND be active (a hidden service cannot be ordered).
            'service_id' => ['required', 'integer', Rule::exists('services', 'id')->where('is_active', true)],
            // Write the requirements OR attach a file (at least one of the two). If you write, write at least 20 characters.
            'requirements' => ['required_without:attachments', 'nullable', 'string', 'min:20', 'max:5000'],
            'reference_links' => ['nullable', 'string', 'max:2000'],
            'budget_idea' => ['nullable', 'string', 'max:100'],
            // Optional files: at most 5; each a PDF, Word file or picture of at most 10 MB.
            // "mimes" looks at what the file really is, not only at its name.
            'attachments' => ['nullable', 'array', 'max:'.OrderAttachment::MAX_FILES],
            'attachments.*' => ['file', 'mimes:'.implode(',', OrderAttachment::EXTENSIONS), 'max:'.OrderAttachment::MAX_SIZE_KB],
        ];
    }

    public function messages(): array
    {
        return [
            'service_id.required' => 'Please choose a service.',
            'service_id.exists' => 'This service is not available. Please choose another one.',
            'requirements.required_without' => 'Please describe the website you need, or attach a file (PDF, Word or text) with the details.',
            'requirements.min' => 'Please write at least 20 characters so we understand what you need.',
            'attachments.max' => 'You can attach at most '.OrderAttachment::MAX_FILES.' files.',
            'attachments.*.mimes' => 'Only PDF, Word (doc, docx), text (txt) and picture (jpg, png, webp) files can be attached.',
            'attachments.*.max' => 'Each file must be 10 MB or smaller.',
            'attachments.*.uploaded' => 'A file could not be uploaded. Please make sure it is 10 MB or smaller.',
        ];
    }
}
