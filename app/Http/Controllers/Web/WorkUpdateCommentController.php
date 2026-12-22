<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Alert;
use App\Models\OrderAttachment;
use App\Models\WorkUpdate;
use App\Models\WorkUpdateComment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * A reply below a work update, with up to 3 pictures (e.g. a screenshot that shows the problem).
 * Who may write: the order's customer, the admin and the team member of the task
 * (WorkUpdate::canBeSeenBy). Anyone else gets 404.
 *
 *   store()  POST /work-updates/{id}/comments
 */
class WorkUpdateCommentController extends Controller
{
    public const MAX_PICTURES = 3;

    public function store(Request $request, WorkUpdate $workUpdate): RedirectResponse
    {
        $user = $request->user();
        if (! $workUpdate->canBeSeenBy($user)) {
            abort(404);
        }

        // Each update has its own form, so each one has its own error box ("reply12", "reply13"...)
        $data = $request->validateWithBag('reply'.$workUpdate->id, [
            'body' => ['required', 'string', 'max:2000'],
            'pictures' => ['nullable', 'array', 'max:'.self::MAX_PICTURES],
            'pictures.*' => ['file', 'mimes:'.implode(',', OrderAttachment::SCREENSHOT_EXTENSIONS), 'max:'.OrderAttachment::MAX_SIZE_KB],
        ], [
            'body.required' => 'Please write your reply.',
            'pictures.max' => 'You can add at most '.self::MAX_PICTURES.' pictures.',
            'pictures.*.mimes' => 'Only pictures (JPG, PNG, WEBP) can be added.',
            'pictures.*.max' => 'Each picture can be at most 10 MB.',
        ]);

        $comment = WorkUpdateComment::create([
            'work_update_id' => $workUpdate->id,
            'user_id' => $user->id,
            'body' => $data['body'],
        ]);

        $task = $workUpdate->task;
        $order = $workUpdate->order();
        foreach ($request->file('pictures', []) as $file) {
            OrderAttachment::create([
                'order_id' => $order->id,
                'task_id' => $task->id,                 // a task file: only the admin, the member and (shared) the customer
                'work_update_comment_id' => $comment->id,
                'uploaded_by' => $user->id,
                'original_name' => $file->getClientOriginalName(),
                'path' => $file->store('order-attachments/'.$order->id, 'local'),
                'mime_type' => $file->getMimeType(),
                'size' => $file->getSize(),
            ]);
        }

        // Tell the others
        $about = '"'.$task->title.'" (order #'.$order->id.')';
        if (! $user->isCustomer()) {
            Alert::send($order->customer_id, 'New reply about '.$about.'.', route('customer.orders.show', $order, false).'#work-updates');
        }
        if (! $user->isAdmin()) {
            Alert::sendToAdmins($user->name.' replied about '.$about.'.', route('admin.projects.show', $task->project_id, false));
        }
        if ($user->id != $task->assigned_to) {
            $task->tellMember(($user->isCustomer() ? 'The customer' : 'The admin').' replied about this work: '.$data['body']);
        }

        return back()->with('success', 'Your reply was sent.');
    }
}
