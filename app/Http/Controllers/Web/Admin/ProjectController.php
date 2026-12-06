<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Project;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Projects, managed by the ADMIN (plan Day 28-29, requirement 6.6).
 * One project per order, started only after the 30% advance is paid (business rule 8.2).
 *
 *   index()  GET  /admin/projects               all projects with their progress
 *   store()  POST /admin/orders/{id}/project    start the project for an order
 *   show()   GET  /admin/projects/{id}          the project: tasks, "Add task" form
 */
class ProjectController extends Controller
{
    public function index(): View
    {
        $projects = Project::with(['order.customer', 'order.service'])
            ->withCount('tasks')
            ->orderBy('id', 'desc')
            ->get();

        return view('admin.projects.index', [
            'projects' => $projects,
        ]);
    }

    public function store(Order $order): RedirectResponse
    {
        // Only after the 30% advance, and only one project per order (see Order::canStartProject).
        if (! $order->canStartProject()) {
            return back()->with('error', 'A project can be started only once, after the 30% advance is paid.');
        }

        $project = new Project();
        $project->order_id = $order->id;
        $project->title = $order->service->name.' for '.$order->customer->name;
        $project->start_date = now()->toDateString();
        $project->save();

        return redirect()->route('admin.projects.show', $project)
            ->with('success', 'Project started. Now add the tasks and give each one to a team member.');
    }

    public function show(Project $project): View
    {
        $tasks = $project->tasks()->with(['assignee', 'submissions.submitter', 'submissions.reviewer'])->orderBy('due_date')->orderBy('id')->get();

        // For the "Assign to" list: only active team members
        $members = User::where('role', User::ROLE_TEAM_MEMBER)
            ->where('status', 'active')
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
