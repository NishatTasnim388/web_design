<?php

namespace App\Http\Controllers\Web;

use App\Models\Alert;
use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * The CONTACT FORM on the public Contact page. Anyone can send a message (no login).
 *
 *   store()  POST /contact
 */
class ContactController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        // "website" is a hidden field that people never see. A spam robot fills it, so we throw those messages away.
        if ($request->filled('website')) {
            return redirect()->route('contact')->with('success', 'Thank you! We got your message and will reply soon.');
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'message' => ['required', 'string', 'min:10', 'max:2000'],
        ], [
            'name.required' => 'Please write your name.',
            'email.required' => 'Please write your email.',
            'email.email' => 'Please write a correct email address.',
            'message.required' => 'Please write your message.',
            'message.min' => 'Your message is too short (at least 10 characters).',
        ]);

        ContactMessage::create($data);

        // Redirect back to the page (not a plain view) so a refresh does not send the message again.
        Alert::sendToAdmins('New message from the contact form.', route('admin.messages.index', [], false));

        return redirect()->route('contact')->with('success', 'Thank you! We got your message and will reply soon.');
    }
}
