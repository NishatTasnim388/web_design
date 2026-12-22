<?php

namespace App\Http\Requests\Team;

use App\Models\OrderAttachment;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A team member hands in a finished task (plan Day 31): a short note, and a link and/or files.
 *   attachments[]          files the admin may later show to the customer (e.g. the design pictures)
 *   private_attachments[]  files only for the admin, never for the customer
 *   private_note           a note only for the admin
 */
class SubmitTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // the controller checks that the task belongs to this member
    }

    public function rules(): array
    {
        return [
            'note' => ['required', 'string', 'min:5', 'max:2000'],
            'private_note' => ['nullable', 'string', 'max:2000'],
            // A link to the work (Google Drive, GitHub, a test site), or the files themselves
            'work_link' => ['required_without_all:attachments,private_attachments', 'nullable', 'url', 'max:255'],
            'attachments' => ['nullable', 'array', 'max:'.OrderAttachment::TASK_MAX_FILES],
            'attachments.*' => ['file', 'mimes:'.implode(',', OrderAttachment::EXTENSIONS), 'max:'.OrderAttachment::MAX_SIZE_KB],
            'private_attachments' => ['nullable', 'array', 'max:'.OrderAttachment::TASK_MAX_FILES],
            'private_attachments.*' => ['file', 'mimes:'.implode(',', OrderAttachment::EXTENSIONS), 'max:'.OrderAttachment::MAX_SIZE_KB],
        ];
    }

    public function messages(): array
    {
        return [
            'note.required' => 'Please write a short note about what you did.',
            'note.min' => 'The note is too short. Please write at least 5 characters.',
            'work_link.required_without_all' => 'Please add the link to your finished work, or attach the files.',
            'attachments.max' => 'You can attach at most '.OrderAttachment::TASK_MAX_FILES.' files.',
            'private_attachments.max' => 'You can attach at most '.OrderAttachment::TASK_MAX_FILES.' admin-only files.',
            'attachments.*.mimes' => 'Only PDF, Word, text and picture files are allowed.',
            'private_attachments.*.mimes' => 'Only PDF, Word, text and picture files are allowed.',
            'attachments.*.max' => 'Each file can be at most 10 MB.',
            'private_attachments.*.max' => 'Each file can be at most 10 MB.',
            'work_link.url' => 'The work link must be a full web address, for example https://drive.google.com/...',
        ];
    }
}
