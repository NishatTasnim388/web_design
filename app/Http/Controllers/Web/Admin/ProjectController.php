<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Project;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use App\Support\Search;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Projects, managed by the ADMIN (plan Day 28-29, requirement 6.6).
 * One project per order, started only after the 30% advance is paid (business rule 8.2).
 *
 *   index()  GET  /admin/projects?status=&member=  all projects: progress, task statuses, filters
 *   store()  POST /admin/orders/{id}/project    start the project for an older order (new ones start by themselves when the advance is paid)
 *   show()   GET  /admin/projects/{id}          the project: tasks, "Add task" form
 */
class ProjectController extends Controller
{
    /** All projects, newest first, with the status and team member filters. */
    public function index(Request $request): View|RedirectResponse
    {
        $status = $request->query('status');
        $memberId = $request->query('member');

        // A wrong status or member in the address: show all projects with a message.
        $members = User::where('role', User::ROLE_TEAM_MEMBER)->orderBy('name')->get();
        if (($status && ! in_array($status, Order::STATUSES)) || ($memberId && ! $members->contains('id', (int) $memberId))) {
            return redirect()->route('admin.projects.index')->with('error', 'The selected filter is invalid.');
        }

        $query = Project::with(['order.customer', 'order.service', 'tasks.assignee'])
            ->withCount('tasks')
            ->orderBy('id', 'desc');

        // Filter by the order's status (e.g. Advance Paid, Preview Sent)
        if ($status) {
            $query->whereHas('order', function ($q) use ($status) {
                $q->where('status', $status);
            });
        }

        // Search: project title, customer name or email
        $q = Search::clean($request->query('q'));
        if ($q != '') {
            $like = Search::like($q);
            $query->where(function ($w) use ($like) {
                $w->where('title', 'like', $like)->orWhereHas('order.customer', function ($c) use ($like) {
                    $c->where('name', 'like', $like)->orWhere('email', 'like', $like);
                });
            });
        }

        // Filter by team member: only projects where this member has a task
        if ($memberId) {
            $query->whereHas('tasks', function ($q) use ($memberId) {
                $q->where('assigned_to', $memberId);
            });
        }

        return view('admin.projects.index', [
            'projects' => $query->get(),
            'status' => $status,
            'memberId' => $memberId,
            'q' => $q,
            'members' => $members,
            // Only these statuses can have a project
            'statuses' => array_merge(Order::PROJECT_STATUSES, [Order::COMPLETED]),
        ]);
    }

    /** Start the project for an order: only after the 30% advance, once per order (the order status does not change). */
    public function store(Order $order): RedirectResponse
    {
        // Only after the 30% advance, and only one project per order (see Order::canStartProject).
        if (! $order->canStartProject()) {
            return back()->with('error', 'A project can be started only once, after the 30% advance is paid.');
        }

        $project = $order->startProject();

        return redirect()->route('admin.projects.show', $project)
            ->with('success', 'Project started. Now add the tasks and give each one to a team member.');
    }

    /** One project: progress, tasks with their submissions to review, send preview, add task. */
    public function show(Project $project): View
    {
        $tasks = $project->tasks()->with(['assignee', 'submissions.submitter', 'submissions.reviewer', 'submissions.files', 'workUpdates.files', 'workUpdates.comments.author', 'workUpdates.comments.files'])->orderBy('due_date')->orderBy('id')->get();

        // For the "Assign to" list: only active team members
        $members = User::where('role', User::ROLE_TEAM_MEMBER)
            ->where('status', 'active')
            // open_tasks_count: tasks not approved yet, so the admin sees who is free
            ->withCount(['assignedTasks as open_tasks_count' => function ($query) {
                $query->where('status', '!=', \App\Models\Task::APPROVED);
            }])
            ->orderBy('name')
            ->get();

        return view('admin.projects.show', [
            'project' => $project,
            'order' => $project->order,
            'tasks' => $tasks,
            'members' => $members,
        ]);
    }
}
