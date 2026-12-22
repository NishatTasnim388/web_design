<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Models\Alert;
use App\Models\OrderAttachment;
use App\Models\Task;
use App\Models\WorkUpdate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * The ADMIN shows finished work of a task to the customer, and sends the customer's changes to the team member.
 *
 *   store()    POST /admin/tasks/{id}/share              show the work (message, link, chosen files)
 *   forward()  POST /admin/work-updates/{id}/forward     send "Changes needed" back to the team member
 */
class WorkUpdateController extends Controller
{
    public function store(Request $request, Task $task): RedirectResponse
    {
        // Only handed-in work can be shown, and not while the order is closed
        $order = $task->project->order;
        if (! $task->submissions()->exists() || in_array($order->status, ['Completed', 'Cancelled', 'Rejected'])) {
            return back()->with('error', 'Only handed-in work of a running project can be shown to the customer.');
        }

        $data = $request->validateWithBag('share'.$task->id, [
            'message' => ['required', 'string', 'max:2000'],
            'link' => ['nullable', 'url', 'max:255'],
            'files' => ['nullable', 'array'],
            'files.*' => ['integer'],
        ], [
            'message.required' => 'Please write a short message for the customer.',
            'link.url' => 'The link must be a full web address, for example https://...',
        ]);

        $update = WorkUpdate::create([
            'task_id' => $task->id,
            'shared_by' => $request->user()->id,
            'message' => $data['message'],
            'link' => $data['link'] ?? null,
            'status' => WorkUpdate::WAITING,
        ]);

        // Only files handed in for THIS task, and never an admin-only one (the ids come from the browser)
        $fileIds = OrderAttachment::where('task_id', $task->id)
            ->whereNotNull('task_submission_id')
            ->where('admin_only', false)
            ->whereIn('id', array_map('intval', $data['files'] ?? []))
            ->pluck('id');
        $update->files()->attach($fileIds);

        Alert::send($order->customer_id, 'New work to check: "'.$task->title.'" (order #'.$order->id.'). Please tell us what you think.', route('customer.orders.show', $order, false).'#work-updates');
        $task->tellMember('The admin showed this work to the customer.');

        return back()->with('success', '"'.$task->title.'" was shown to '.$order->customer->name.'.');
    }

    public function forward(Request $request, WorkUpdate $workUpdate): RedirectResponse
    {
        if (! $workUpdate->needsForwarding()) {
            return back()->with('error', 'There are no new changes to send for this update.');
        }

        // The task opens again for the member, with the customer's words as the correction note
        $task = $workUpdate->task;

        // Work still waiting for the admin's review is not the final version any more
        $task->submissions()->whereNull('review_result')->update([
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
            'review_result' => Task::CORRECTION_NEEDED,
        ]);

        $task->status = Task::CORRECTION_NEEDED;
        $task->correction_note = 'The customer asked: '.$workUpdate->answer;
        $task->save();
        $task->tellMember('The customer asked for changes: '.$workUpdate->answer);

        $workUpdate->forwarded_at = now();
        $workUpdate->save();

        return back()->with('success', 'The changes were sent to '.$task->assignee->name.'.');
    }
}
