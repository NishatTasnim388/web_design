<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RequestCorrectionsRequest;
use App\Models\Alert;
use App\Models\Order;
use App\Models\Task;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * The ADMIN's internal review of the work a team member submitted (plan Day 32, requirement 6.7).
 * A "Submitted" task is either approved, or sent back to development with a correction note.
 * Each decision is saved on the submission: who reviewed it, when, and the result.
 *
 *   approve()           POST /admin/tasks/{id}/approve      the work is good: task -> Approved
 *   requestCorrections() POST /admin/tasks/{id}/corrections the work needs changes: task -> Correction Needed
 */
class TaskReviewController extends Controller
{
    /** Approve the submitted work: task -> Approved, progress 100%, the review is saved on the submission. */
    public function approve(Request $request, Task $task): RedirectResponse
    {
        $submission = $this->waitingSubmission($task);
        if (! $submission) {
            return back()->with('error', 'There is no submitted work to approve for this task.');
        }

        $task->status = Task::APPROVED;
        $task->progress = 100;
        $task->correction_note = null;
        $task->save();

        $this->saveReview($request, $submission, 'Approved');

        // The last task of a customer's change request is approved: the request is resolved
        if ($task->revisionRequest) {
            $task->revisionRequest->resolveIfAllTasksApproved();
        }

        // The task was opened again after the preview was sent. Now all is finished, so the customer can answer the preview.
        $order = $task->project->order;
        if ($order->status == Order::PREVIEW_SENT && ! $order->hasUnfinishedTasks()) {
            Alert::send($order->customer_id, 'The work on the preview of order #'.$order->id.' is finished. Please check it again.', route('customer.orders.show', $order, false));
        }

        return back()->with('success', 'Task "'.$task->title.'" was approved.');
    }

    /** Send the work back: task -> Correction Needed with the admin's note; the member can work and submit again. */
    public function requestCorrections(RequestCorrectionsRequest $request, Task $task): RedirectResponse
    {
        $submission = $this->waitingSubmission($task);
        if (! $submission) {
            return back()->with('error', 'There is no submitted work to review for this task.');
        }

        // The task goes back to development; the member sees the note on the task page.
        $task->status = Task::CORRECTION_NEEDED;
        $task->correction_note = $request->correction_note;
        $task->save();

        $task->tellMember('The admin asked for corrections.');
        $this->saveReview($request, $submission, Task::CORRECTION_NEEDED);

        return back()->with('success', 'Task "'.$task->title.'" was sent back to '.$task->assignee->name.' for corrections.');
    }

    // ---------------------------------------------------------------------
    // Helper methods (used only inside this controller)
    // ---------------------------------------------------------------------

    /** The submission the admin has to review now: only for a "Submitted" task, and not reviewed yet. */
    private function waitingSubmission(Task $task)
    {
        if ($task->status != Task::SUBMITTED) {
            return null;
        }

        return $task->submissions()->whereNull('review_result')->orderBy('id', 'desc')->first();
    }

    /** Who reviewed it, when, and the result. */
    private function saveReview(Request $request, $submission, string $result): void
    {
        $submission->reviewed_by = $request->user()->id;
        $submission->reviewed_at = now();
        $submission->review_result = $result;
        $submission->save();
    }
}
