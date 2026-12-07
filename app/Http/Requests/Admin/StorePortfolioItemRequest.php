<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/** The admin adds a delivered project to the public portfolio (plan Day 38). */
class StorePortfolioItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // the route already allows only the admin
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'description' => ['required', 'string', 'max:1000'],
            // A screenshot of the website: a picture, at most 2 MB
            'image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'live_link' => ['nullable', 'url', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'image.required' => 'Please choose a picture of the website.',
            'image.image' => 'The file must be a picture.',
            'image.mimes' => 'The picture must be a JPG, PNG or WEBP file.',
            'image.max' => 'The picture must not be bigger than 2 MB.',
            'live_link.url' => 'The website link must be a full web address, for example https://example.com',
        ];
    }
}
