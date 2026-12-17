<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\TaskRequest;
use App\Models\OrderAttachment;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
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
    public function store(TaskRequest $request, Project $project, OrderService $orders): RedirectResponse
    {
        $task = new Task();
        $task->project_id = $project->id;
        $task->title = $request->title;
        $task->description = $request->description ?? ''; // empty when the admin attached only a file
        $task->due_date = $request->due_date;
        $task->assigned_to = $request->assigned_to;
        $task->status = Task::TO_DO;   // every new task starts as To Do with 0% progress
        $task->progress = 0;
        $task->save();

        // Files for the team member (PDF brief, design, pictures)
        $orders->attachFiles($project->order, $request->user(), $request->file('attachments', []), null, $task->id);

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
    public function update(TaskRequest $request, Task $task, OrderService $orders): RedirectResponse
    {
        if ($task->status == Task::APPROVED) {
            return back()->with('error', 'This task is already approved, so it cannot be changed.');
        }

        // Files that stay after the admin ticked "Remove" on some, plus the new ones
        $removeIds = array_map('intval', $request->input('remove_files', []));
        $staying = $task->attachments()->whereNotIn('id', $removeIds)->count();
        $newFiles = $request->file('attachments', []);

        if ($staying + count($newFiles) > OrderAttachment::TASK_MAX_FILES) {
            return back()->withInput()->withErrors(['attachments' => 'A task can have at most '.OrderAttachment::TASK_MAX_FILES.' files. Remove one first.']);
        }
        // A task needs words or a file
        if (trim((string) $request->description) == '' && $staying + count($newFiles) == 0) {
            return back()->withInput()->withErrors(['description' => 'Please write what should be done, or attach a file.']);
        }

        $task->title = $request->title;
        $task->description = $request->description ?? '';
        $task->due_date = $request->due_date;
        $task->assigned_to = $request->assigned_to;
        $task->save();

        // Only files of THIS task can be removed here (the id comes from the browser, so it is checked)
        foreach ($task->attachments()->whereIn('id', $removeIds)->get() as $file) {
            Storage::disk('local')->delete($file->path);
            $file->delete();
        }
        $orders->attachFiles($task->project->order, $request->user(), $newFiles, null, $task->id);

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
        foreach ($task->attachments as $file) {
            Storage::disk('local')->delete($file->path); // the rows go with the task (cascade), the files on the disk we remove here
        }
        $task->delete(); // its submissions go with it (cascade)

        return redirect()->route('admin.projects.show', $projectId)
            ->with('success', 'Task "'.$title.'" was deleted.');
    }
}
