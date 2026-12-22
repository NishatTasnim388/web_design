<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * The ADMIN reads the messages that visitors sent from the Contact page.
 *
 *   index()    GET    /admin/messages              all messages, new ones first (then they count as read)
 *   toggle()   POST   /admin/messages/{id}/read    mark as read / unread
 *   destroy()  DELETE /admin/messages/{id}         delete a message
 */
class ContactMessageController extends Controller
{
    public function index(): View
    {
        $messages = ContactMessage::orderBy('is_read')->orderBy('id', 'desc')->get(); // unread first, newest first

        // Opening the page means they are seen: the number in the menu goes away.
        // $messages was loaded before, so the new ones are still marked "New" this one time.
        ContactMessage::where('is_read', false)->update(['is_read' => true]);

        return view('admin.messages.index', ['messages' => $messages]);
    }

    public function toggle(ContactMessage $message): RedirectResponse
    {
        $message->is_read = ! $message->is_read;
        $message->save();

        return back();
    }

    public function destroy(ContactMessage $message): RedirectResponse
    {
        $message->delete();

        return back()->with('success', 'Message deleted.');
    }
}
