<?php

namespace App\Http\Controllers\Web\Admin;

use App\Models\Alert;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\TaskRequest;
use App\Models\RevisionRequest;
use App\Models\Task;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The REVISIONS CENTER of the ADMIN: bug reports, change requests and preview comments of customers.
 * From a request the admin makes tasks and gives them to team members, which sends the work back to development.
 *
 *   index()      GET  /admin/revisions                  all requests (filter: ?show=open|assigned|resolved)
 *   storeTask()  POST /admin/revisions/{id}/task        add a task for this request and give it to a team member
 *   resolve()    POST /admin/revisions/{id}/resolve     close a request by hand (e.g. it needed no work)
 */
class RevisionController extends Controller
{
    /** All requests with order, screenshots and tasks. Open ones first. Also the active team members for "Assign to". */
    public function index(Request $request): View
    {
        $request->user()->markSeen('feedback'); // the red number in the menu goes back to 0

        $all = RevisionRequest::with(['order.customer', 'order.service', 'order.project.tasks', 'attachments', 'tasks.assignee'])
            ->orderByRaw("CASE WHEN status = 'Open' THEN 0 ELSE 1 END") // open requests first
            ->orderBy('id', 'desc')
            ->get();

        // Counters for the filter buttons
        $counts = [
            'all' => $all->count(),
            'open' => $all->filter(function ($r) {
                return $r->statusLabel() == 'Open';
            })->count(),
            'assigned' => $all->filter(function ($r) {
                return $r->statusLabel() == 'Assigned';
            })->count(),
            'resolved' => $all->filter(function ($r) {
                return $r->statusLabel() == 'Resolved';
            })->count(),
        ];

        // The filter: only the values we know; anything else shows all
        $show = $request->query('show');
        if (in_array($show, ['open', 'assigned', 'resolved'])) {
            $revisions = $all->filter(function ($r) use ($show) {
                return strtolower($r->statusLabel()) == $show;
            });
        } else {
            $show = 'all';
            $revisions = $all;
        }

        // For the "Assign to" list: only active team members
        $members = User::where('role', User::ROLE_TEAM_MEMBER)
            ->where('status', 'active')
            ->orderBy('name')
            ->get();

        return view('admin.revisions.index', [
            // Answers to work we showed (changes to send, customer replies to answer)
            'workFeedback' => \App\Models\WorkUpdate::needingAttention(),
            'revisions' => $revisions,
            'members' => $members,
            'counts' => $counts,
            'show' => $show,
        ]);
    }

    /** Add a task (To Do) to the order's project for this request, and give it to a team member. */
    public function storeTask(TaskRequest $request, RevisionRequest $revisionRequest): RedirectResponse
    {
        if ($revisionRequest->isResolved()) {
            return back()->with('error', 'This request is already resolved.');
        }

        $project = $revisionRequest->order->project;
        if (! $project) {
            return back()->with('error', 'This order has no project.');
        }

        $task = new Task();
        $task->project_id = $project->id;
        $task->revision_request_id = $revisionRequest->id; // so the team member sees the customer's words and screenshots
        $task->title = $request->title;
        $task->description = $request->description;
        $task->due_date = $request->due_date;
        $task->assigned_to = $request->assigned_to;
        $task->status = Task::TO_DO; // the work is back in development
        $task->progress = 0;
        $task->save();
        $task->tellMember('The admin gave you this task.');

        return back()->with('success', 'Task added and given to '.$task->assignee->name.'.');
    }

    /** Close a request without (more) work. */
    public function resolve(RevisionRequest $revisionRequest): RedirectResponse
    {
        $revisionRequest->status = 'Resolved';
        $revisionRequest->save();

        Alert::send($revisionRequest->order->customer_id, 'Your change request for order #'.$revisionRequest->order_id.' is resolved.', route('customer.orders.show', $revisionRequest->order_id, false));

        return back()->with('success', 'The request was marked as resolved.');
    }
}
