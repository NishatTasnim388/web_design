<?php

namespace App\Http\Controllers\Web\Customer;

use App\Http\Controllers\Controller;
use App\Models\Alert;
use App\Models\WorkUpdate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * The CUSTOMER answers a work update the admin showed: "Looks good", or "Changes needed" with what to change.
 *
 *   answer()  POST /customer/work-updates/{id}/answer   (answer = good | changes)
 */
class WorkUpdateController extends Controller
{
    public function answer(Request $request, WorkUpdate $workUpdate): RedirectResponse
    {
        // Only the customer of this order (anyone else: 404)
        if ($workUpdate->order()->customer_id != $request->user()->id) {
            abort(404);
        }

        if ($workUpdate->status != WorkUpdate::WAITING) {
            return back()->with('error', 'You have already answered this update. Write a reply below it if you want to add something.');
        }

        $data = $request->validateWithBag('answer'.$workUpdate->id, [
            'answer' => ['required', 'in:good,changes'],
            'note' => ['required_if:answer,changes', 'nullable', 'string', 'max:2000'],
        ], [
            'note.required_if' => 'Please write what should be changed.',
        ]);

        $changes = $data['answer'] == 'changes';
        $workUpdate->status = $changes ? WorkUpdate::CHANGES_NEEDED : WorkUpdate::LOOKS_GOOD;
        $workUpdate->answer = $data['note'] ?? null;
        $workUpdate->answered_at = now();
        $workUpdate->save();

        $task = $workUpdate->task;
        $order = $workUpdate->order();
        $words = $changes ? 'asked for changes to' : 'is happy with';
        Alert::sendToAdmins($request->user()->name.' '.$words.' "'.$task->title.'" (order #'.$order->id.').', route('admin.projects.show', $task->project_id, false));
        // Good news goes to the member at once. Changes go through the admin first ("Send the changes to ...").
        if (! $changes) {
            $task->tellMember('The customer is happy with this work.');
        }

        return back()->with('success', $changes
            ? 'Thank you. We will make the changes and show you the work again.'
            : 'Thank you for your answer!');
    }
}
