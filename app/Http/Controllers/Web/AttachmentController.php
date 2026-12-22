<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\OrderAttachment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/**
 * Opens a file the customer attached to an order.
 * The files are in a private folder, so the browser can reach them only through this controller.
 *
 *   show()  GET /attachments/{id}   picture / PDF: opens in the browser; Word file: downloads
 *
 * Who may open it (Order::canBeSeenBy): the admin, the customer who owns the order,
 * and a team member who has a task in that order's project. Anyone else gets 404.
 */
class AttachmentController extends Controller
{
    public function show(Request $request, OrderAttachment $attachment): Response
    {
        // 1. Is this person allowed to see this order?
        if (! $attachment->order->canBeSeenBy($request->user())) {
            abort(404);
        }

        // 1b. A file of a task (a brief, handed-in work, a reply picture) is for the admin and the team
        //     member of that task. The customer may open it only when the admin showed it in a work update
        //     (never an admin-only file). Anyone else gets 404.
        if ($attachment->task_id) {
            $user = $request->user();
            $task = $attachment->task;
            $isMember = $task && $task->assigned_to == $user->id;
            $customerMay = $user->isCustomer() && $attachment->isSharedWithCustomer();
            if (! $user->isAdmin() && ! $isMember && ! $customerMay) {
                abort(404);
            }
        }

        // 2. The file must still be there.
        $disk = Storage::disk('local');
        if (! $disk->exists($attachment->path)) {
            abort(404);
        }

        // nosniff: the browser must treat the file exactly as the type we say, never run it as a page.
        $headers = [
            'Content-Type' => $attachment->mime_type,
            'X-Content-Type-Options' => 'nosniff',
        ];

        // 3. Pictures and PDFs open in the browser; Word files (and ?download=1) are downloaded.
        if ($attachment->opensInBrowser() && ! $request->boolean('download')) {
            return $disk->response($attachment->path, $attachment->original_name, $headers);
        }

        return $disk->download($attachment->path, $attachment->original_name, $headers);
    }
}
