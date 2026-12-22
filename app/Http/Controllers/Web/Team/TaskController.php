<?php

namespace App\Http\Controllers\Web\Team;

use App\Models\Alert;
use App\Http\Controllers\Controller;
use App\Http\Requests\Team\SubmitTaskRequest;
use App\Http\Requests\Team\UpdateTaskProgressRequest;
use App\Models\Task;
use App\Models\TaskSubmission;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * A TEAM MEMBER's own tasks (plan Day 30, requirement 6.6).
 * Only routes with auth + role:team_member reach this controller.
 * A member never sees or changes another member's task: that gives 404.
 *
 *   index()           GET  /team                     My Tasks (only the tasks given to me)
 *   show()            GET  /team/tasks/{id}          one task + the customer's requirements and files
 *   updateProgress()  POST /team/tasks/{id}/progress change status (To Do / In Progress) and progress %
 *   submit()          POST /team/tasks/{id}/submit   hand in the finished work (note + link)
 */
class TaskController extends Controller
{
    /** My Tasks: only the tasks given to the logged-in member, with the counters. */
    public function index(Request $request): View
    {
        // where('assigned_to', me): the filtered query is the main protection here.
        $tasks = Task::with(['project.order.service'])
            ->where('assigned_to', $request->user()->id)
            ->orderByDesc('has_news') // tasks with news first
            ->orderByRaw("CASE WHEN status = 'Approved' THEN 1 ELSE 0 END") // finished tasks last
            ->orderBy('due_date')
            ->get();

        $stats = [
            'open' => $tasks->where('status', '!=', Task::APPROVED)->count(),
            'in_progress' => $tasks->where('status', Task::IN_PROGRESS)->count(),
            'late' => $tasks->filter(function ($task) {
                return $task->isOverdue();
            })->count(),
            'approved' => $tasks->where('status', Task::APPROVED)->count(),
        ];

        return view('team.dashboard', [
            'tasks' => $tasks,
            'stats' => $stats,
        ]);
    }

    /** One of my tasks with the order's requirements, my submissions and the admin's reviews. */
    public function show(Request $request, Task $task): View
    {
        $this->checkMine($request, $task);

        // The member opens the task, so the notification is read. $isNew highlights it this one time.
        $isNew = $task->has_news;
        if ($isNew) {
            $task->has_news = false;
            $task->save();
        }

        return view('team.tasks.show', [
            'isNew' => $isNew,
            'task' => $task,
            'submissions' => $task->submissions()->with(['reviewer', 'files'])->orderBy('id', 'desc')->get(),
            // The work of this task the admin showed to the customer, with the answers and replies
            'workUpdates' => $task->workUpdates()->with(['files', 'comments.author', 'comments.files'])->get(),
            'project' => $task->project,
            'order' => $task->project->order,
            'change' => $task->revisionRequest()->with('attachments')->first(), // the customer's request this task is for (or null)
        ]);
    }

    /** Save status (To Do or In Progress) and progress %. Not while the task waits for review or is Approved. */
    public function updateProgress(UpdateTaskProgressRequest $request, Task $task): RedirectResponse
    {
        $this->checkMine($request, $task);

        // Work that is waiting for review or already approved cannot be changed here.
        if (! $task->memberCanUpdate()) {
            return back()->with('error', 'This task is '.$task->status.', so it cannot be changed now.');
        }

        $task->status = $request->status;
        $task->progress = $request->progress;

        // Some progress means the work has started.
        if ($task->progress > 0 && $task->status == Task::TO_DO) {
            $task->status = Task::IN_PROGRESS;
        }

        $task->save();

        return back()->with('success', 'Saved: '.$task->status.', '.$task->progress.'% done.');
    }

    /**
     * The member hands in the finished work (plan Day 31, requirement 6.7):
     * a short note and a link to the work. The task becomes "Submitted" and waits for the admin's review.
     */
    public function submit(SubmitTaskRequest $request, Task $task, OrderService $orders): RedirectResponse
    {
        $this->checkMine($request, $task);

        // Only work that is still with the member can be handed in (not twice, not after approval).
        if (! $task->memberCanUpdate()) {
            return back()->with('error', 'This task is '.$task->status.', so it cannot be submitted now.');
        }

        // 1. Save the submission: who, when, the note, the admin-only note and the link.
        $submission = new TaskSubmission();
        $submission->task_id = $task->id;
        $submission->submitted_by = $request->user()->id;
        $submission->note = $request->note;
        $submission->private_note = $request->private_note;
        $submission->work_link = $request->work_link;
        $submission->submitted_at = now();
        $submission->save();

        // 1b. The files: the ones the admin may show to the customer, and the admin-only ones
        $order = $task->project->order;
        $orders->attachWorkFiles($order, $request->user(), $request->file('attachments', []), $task, $submission, false);
        $orders->attachWorkFiles($order, $request->user(), $request->file('private_attachments', []), $task, $submission, true);

        // 2. The task now waits for the admin: Submitted, 100% done, old correction note cleared.
        $task->status = Task::SUBMITTED;
        $task->progress = 100;
        $task->correction_note = null;
        $task->save();

        Alert::sendToAdmins($request->user()->name.' submitted the task "'.$task->title.'".', route('admin.projects.show', $task->project_id, false));

        return redirect()->route('team.tasks.show', $task)
            ->with('success', 'Your work was submitted. The admin will review it.');
    }

    // ---------------------------------------------------------------------
    // Helper methods (used only inside this controller)
    // ---------------------------------------------------------------------

    /** Someone else's task: 404, so we do not even admit it exists. */
    private function checkMine(Request $request, Task $task): void
    {
        if ($task->assigned_to != $request->user()->id) {
            abort(404);
        }
    }
}
