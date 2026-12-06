<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/** The admin sends the preview link of the website to the customer (plan Day 33). */
class SendPreviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // the route already allows only the admin
    }

    public function rules(): array
    {
        return [
            'preview_link' => ['required', 'url', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'preview_link.required' => 'Please add the link where the customer can see the preview.',
            'preview_link.url' => 'The preview link must be a full web address, for example https://preview.example.com',
        ];
    }
}
