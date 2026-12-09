<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\TaskRequest;
use App\Models\RevisionRequest;
use App\Models\Task;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * The customer's revision comments, seen by the ADMIN (plan Day 34).
 * From a comment the admin makes correction tasks and gives them to team members,
 * which sends the work back to development.
 *
 *   index()      GET  /admin/revisions                    all revision requests, open ones first
 *   storeTask()  POST /admin/revisions/{id}/task          add a correction task for this request
 */
class RevisionController extends Controller
{
    /** All revision requests with their order, open ones first. Also the active team members for the "Assign to" list. */
    public function index(): View
    {
        $revisions = RevisionRequest::with(['order.customer', 'order.service', 'order.project.tasks'])
            ->orderByRaw("CASE WHEN status = 'Open' THEN 0 ELSE 1 END") // open requests first
            ->orderBy('id', 'desc')
            ->get();

        // For the "Assign to" list: only active team members
        $members = User::where('role', User::ROLE_TEAM_MEMBER)
            ->where('status', 'active')
            ->orderBy('name')
            ->get();

        return view('admin.revisions.index', [
            'revisions' => $revisions,
            'members' => $members,
        ]);
    }

    /** Add a correction task (To Do) to the order's project for this revision request. */
    public function storeTask(TaskRequest $request, RevisionRequest $revisionRequest): RedirectResponse
    {
        $project = $revisionRequest->order->project;
        if (! $project) {
            return back()->with('error', 'This order has no project.');
        }

        $task = new Task();
        $task->project_id = $project->id;
        $task->title = $request->title;
        $task->description = $request->description;
        $task->due_date = $request->due_date;
        $task->assigned_to = $request->assigned_to;
        $task->status = Task::TO_DO; // the work is back in development
        $task->progress = 0;
        $task->save();

        return back()->with('success', 'Correction task added and given to '.$task->assignee->name.'.');
    }
}
