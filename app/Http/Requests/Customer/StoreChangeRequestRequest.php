<?php

namespace App\Http\Requests\Customer;

use App\Models\OrderAttachment;
use App\Models\RevisionRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Checks the "Report a bug or ask for a change" form before the controller runs. */
class StoreChangeRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        // The route already allows only logged-in customers; the controller checks that the order is theirs.
        return true;
    }

    public function rules(): array
    {
        return [
            'type' => ['required', Rule::in(RevisionRequest::TYPES)],
            'comments' => ['required', 'string', 'min:10', 'max:3000'],
            // The page of the website the customer means, e.g. https://myshop.com/contact (optional, http or https only)
            'page_url' => ['nullable', 'string', 'max:255', 'regex:#^https?://#i'],
            // Screenshots: up to 5 pictures, each at most 10 MB ("mimes" looks at what the file really is)
            'screenshots' => ['nullable', 'array', 'max:'.OrderAttachment::MAX_FILES],
            'screenshots.*' => ['file', 'mimes:'.implode(',', OrderAttachment::SCREENSHOT_EXTENSIONS), 'max:'.OrderAttachment::MAX_SIZE_KB],
        ];
    }

    public function messages(): array
    {
        return [
            'type.required' => 'Please choose what you want to report.',
            'type.in' => 'Please choose one of the types in the list.',
            'comments.required' => 'Please describe the problem or the change you want.',
            'comments.min' => 'Please write at least 10 characters so the team understands.',
            'page_url.regex' => 'The page address must start with http:// or https://',
            'screenshots.max' => 'You can add at most '.OrderAttachment::MAX_FILES.' screenshots.',
            'screenshots.*.mimes' => 'Screenshots must be JPG, PNG or WEBP pictures.',
            'screenshots.*.max' => 'Each screenshot must be 10 MB or smaller.',
            'screenshots.*.uploaded' => 'A screenshot could not be uploaded. Please make sure it is 10 MB or smaller.',
        ];
    }
}
