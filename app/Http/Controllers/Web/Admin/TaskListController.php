<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\TaskRequest;
use App\Models\Order;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The ADMIN's Tasks page: every task of every project in one place, so the admin does not have to
 * open each project. Work waiting for review comes first, and a new task can be added here too.
 *
 *   index()  GET  /admin/tasks?show=review|open|all&member=&project=
 *   store()  POST /admin/tasks      add a task to the chosen project (same rules as on the project page)
 */
class TaskListController extends Controller
{
    /** The tabs at the top of the page. */
    public const TABS = [
        'review' => 'Needs your review',
        'open' => 'Not finished',
        'all' => 'All tasks',
    ];

    public function index(Request $request): View
    {
        $request->user()->markSeen('tasks'); // the red number in the menu goes back to 0

        $show = $request->query('show');
        if (! is_string($show) || ! isset(self::TABS[$show])) {
            $show = 'open'; // nothing chosen, or an unknown word in the address
        }
        $memberId = (int) $request->query('member') ?: null;
        $projectId = (int) $request->query('project') ?: null;

        $query = Task::with([
            'assignee', 'project.order.customer',
            'submissions.submitter', 'submissions.reviewer', 'submissions.files',
            'workUpdates.files', 'workUpdates.comments.author', 'workUpdates.comments.files',
        ]);

        if ($show == 'review') {
            $query->where('status', Task::SUBMITTED);
        } elseif ($show == 'open') {
            $query->where('status', '!=', Task::APPROVED);
        }
        if ($memberId) {
            $query->where('assigned_to', $memberId);
        }
        if ($projectId) {
            $query->where('project_id', $projectId);
        }

        // Waiting for review first, then sent back, then the rest by due date
        $tasks = $query
            ->orderByRaw("CASE status WHEN 'Submitted' THEN 0 WHEN 'Correction Needed' THEN 1 WHEN 'In Progress' THEN 2 WHEN 'To Do' THEN 3 ELSE 4 END")
            ->orderBy('due_date')
            ->get();

        // Numbers for the tabs
        $counts = [
            'review' => Task::where('status', Task::SUBMITTED)->count(),
            'open' => Task::where('status', '!=', Task::APPROVED)->count(),
            'all' => Task::count(),
        ];

        return view('admin.tasks.index', [
            'tasks' => $tasks,
            'show' => $show,
            'counts' => $counts,
            'memberId' => $memberId,
            'projectId' => $projectId,
            'projects' => Project::with('order')->orderByDesc('id')->get(),
            'runningProjects' => $this->runningProjects(),
            'members' => User::where('role', User::ROLE_TEAM_MEMBER)->where('status', 'active')
                ->withCount(['assignedTasks as open_tasks_count' => function ($q) {
                    $q->where('status', '!=', Task::APPROVED);
                }])
                ->orderBy('name')->get(),
        ]);
    }

    /** Add a task from the Tasks page: the admin chooses the project in the form. */
    public function store(TaskRequest $request, TaskController $tasks, \App\Services\OrderService $orders): RedirectResponse
    {
        $request->validate(
            ['project_id' => ['required', 'integer', 'in:'.$this->runningProjects()->pluck('id')->implode(',')]],
            ['project_id.required' => 'Please choose the project.', 'project_id.in' => 'Tasks can be added only to a running project.']
        );

        $tasks->store($request, Project::findOrFail($request->project_id), $orders);

        return redirect()->route('admin.tasks.index')
            ->with('success', 'Task "'.$request->title.'" was added.');
    }

    /** Projects where work can still be added (the order is not delivered, rejected or cancelled). */
    private function runningProjects()
    {
        return Project::with('order.customer')
            ->whereHas('order', function ($q) {
                $q->whereIn('status', Order::PROJECT_STATUSES);
            })
            ->orderByDesc('id')
            ->get();
    }
}
