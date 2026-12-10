<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\TaskRequest;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Tasks inside a project, managed by the ADMIN (plan Day 28-29).
 * Each task has a title, description, due date, status, progress and ONE team member.
 *
 *   store()    POST   /admin/projects/{id}/tasks   add a task to the project
 *   edit()     GET    /admin/tasks/{id}/edit       the edit form
 *   update()   PUT    /admin/tasks/{id}            save changes (also give it to another member)
 *   destroy()  DELETE /admin/tasks/{id}            remove a task
 */
class TaskController extends Controller
{
    /** Add a task (To Do, 0%) to a project and give it to an active team member. */
    public function store(TaskRequest $request, Project $project): RedirectResponse
    {
        $task = new Task();
        $task->project_id = $project->id;
        $task->title = $request->title;
        $task->description = $request->description;
        $task->due_date = $request->due_date;
        $task->assigned_to = $request->assigned_to;
        $task->status = Task::TO_DO;   // every new task starts as To Do with 0% progress
        $task->progress = 0;
        $task->save();

        return redirect()->route('admin.projects.show', $project)
            ->with('success', 'Task added and given to '.$task->assignee->name.'.');
    }

    /** The edit form. The current member is listed even if the account was deactivated. */
    public function edit(Task $task): View
    {
        // Active members, plus the current one even if deactivated (so the form shows who has it now)
        $members = User::where('role', User::ROLE_TEAM_MEMBER)
            ->where(function ($query) use ($task) {
                $query->where('status', 'active')->orWhere('id', $task->assigned_to);
            })
            ->orderBy('name')
            ->get();

        return view('admin.tasks.edit', [
            'task' => $task,
            'project' => $task->project,
            'members' => $members,
        ]);
    }

    /** Change title, description, due date or member. An Approved task cannot be changed. */
    public function update(TaskRequest $request, Task $task): RedirectResponse
    {
        if ($task->status == Task::APPROVED) {
            return back()->with('error', 'This task is already approved, so it cannot be changed.');
        }

        $task->title = $request->title;
        $task->description = $request->description;
        $task->due_date = $request->due_date;
        $task->assigned_to = $request->assigned_to;
        $task->save();

        return redirect()->route('admin.projects.show', $task->project_id)
            ->with('success', 'Task "'.$task->title.'" was updated.');
    }

    /** Delete a task and its submissions. An Approved task is kept as a record. */
    public function destroy(Task $task): RedirectResponse
    {
        // Approved work is part of the delivered website: keep it as a record.
        if ($task->status == Task::APPROVED) {
            return back()->with('error', 'An approved task cannot be deleted.');
        }

        $projectId = $task->project_id;
        $title = $task->title;
        $task->delete(); // its submissions go with it (cascade)

        return redirect()->route('admin.projects.show', $projectId)
            ->with('success', 'Task "'.$title.'" was deleted.');
    }
}
