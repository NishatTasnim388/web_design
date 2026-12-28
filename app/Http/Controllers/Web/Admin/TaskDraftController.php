<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Services\TaskSuggestionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Many tasks at once: the admin gets a draft list, edits it and adds the ticked ones.
 *
 *   create()  GET  /admin/projects/{id}/suggest-tasks   the draft list (the saved one, or a new one; ?new=1 makes a new one)
 *   store()   POST /admin/projects/{id}/suggest-tasks   add the ticked tasks
 */
class TaskDraftController extends Controller
{
    public function create(Request $request, Project $project, TaskSuggestionService $suggestions): View|RedirectResponse
    {
        if (! $project->canGetTasks()) {
            return $this->projectClosed($project);
        }

        $members = User::teamForAssigning();
        if ($members->isEmpty()) {
            return redirect()->route('admin.projects.show', $project)->with('error', 'Add an active team member first.');
        }

        // The saved draft. "?new=1" in the address: forget it and make a new list.
        $saved = null;
        if ($project->task_draft && ! $request->boolean('new')) {
            $saved = json_decode($project->task_draft, true);
        }

        // 1. What the admin just typed (after an error)   2. the saved draft   3. a new list
        $rows = $request->old('tasks');
        $fromAi = (bool) $request->old('from_ai');
        if (! $rows) {
            $rows = $saved;
        }
        if (! $rows) {
            $answer = $suggestions->suggest($project->order);
            $fromAi = $answer['fromAi'];
            $rows = $this->makeRows($project, $answer['tasks'], $members);
        }

        return view('admin.tasks.suggest', [
            'project' => $project,
            'members' => $members,
            'rows' => $rows,
            'fromAi' => $fromAi,
            'isSaved' => (bool) $saved,
        ]);
    }

    public function store(Request $request, Project $project): RedirectResponse
    {
        if (! $project->canGetTasks()) {
            return $this->projectClosed($project);
        }

        // "Save draft": keep the list for later, give nothing to anybody. Half-written rows are fine.
        if ($request->input('action') == 'save') {
            $this->saveDraft($project, (array) $request->input('tasks'));

            return redirect()->route('admin.tasks.suggest', $project)->with('success', 'Draft saved. Nobody can see it but you.');
        }

        // Only the ticked rows are checked and saved
        $chosen = [];
        $notChosen = [];
        foreach ((array) $request->input('tasks') as $number => $row) {
            if (! empty($row['selected'])) {
                $chosen[$number] = $row;
            } else {
                $notChosen[$number] = $row;
            }
        }
        if (! $chosen) {
            return back()->withInput()->with('error', 'Please tick at least one task.');
        }

        $validator = validator(['tasks' => $chosen], [
            'tasks.*.title' => ['required', 'string', 'max:150'],
            'tasks.*.description' => ['required', 'string', 'max:5000'],
            'tasks.*.due_date' => ['required', 'date', 'after_or_equal:today'],
            'tasks.*.assigned_to' => ['required', Rule::exists('users', 'id')->where('role', User::ROLE_TEAM_MEMBER)->where('status', 'active')],
        ], [
            'tasks.*.title.required' => 'Every ticked task needs a title.',
            'tasks.*.description.required' => 'Every ticked task needs a description.',
            'tasks.*.due_date.after_or_equal' => 'A due date cannot be in the past.',
        ]);
        if ($validator->fails()) {
            return back()->withInput()->withErrors($validator);
        }

        foreach ($chosen as $row) {
            $task = Task::create([
                'project_id' => $project->id,
                'title' => $row['title'],
                'description' => $row['description'],
                'due_date' => $row['due_date'],
                'assigned_to' => $row['assigned_to'],
                'status' => Task::TO_DO,
                'progress' => 0,
            ]);
            $task->tellMember('The admin gave you this task.');
        }

        // The rows that were not ticked stay in the draft for later
        $this->saveDraft($project, $notChosen);

        return redirect()->route('admin.projects.show', $project)->with('success', count($chosen).' task(s) added.');
    }

    /** A new draft list: every suggested task gets a due date and a team member, and at the end come two empty rows. */
    private function makeRows(Project $project, array $tasks, Collection $members): array
    {
        // The member with the least unfinished work comes first
        $byWork = $members->sortBy('open_tasks_count')->values();

        // Titles the project already has, so the same task is not ticked twice
        $existing = [];
        foreach ($project->tasks as $task) {
            $existing[] = strtolower($task->title);
        }

        // How many days are there for the work? Until the deadline, or 14 when there is none.
        $deadline = $project->order->deadline;
        $days = 14;
        if ($deadline && $deadline->isFuture()) {
            $days = (int) ceil(now()->diffInDays($deadline));
        }

        $rows = [];
        $total = count($tasks);
        foreach ($tasks as $i => $task) {
            // The due dates are spread evenly: 4 tasks in 20 days = day 5, 10, 15 and 20
            $dayNumber = max(1, (int) ceil($days * ($i + 1) / $total));

            $rows[] = [
                'selected' => in_array(strtolower($task['title']), $existing) ? null : 1,
                'title' => $task['title'],
                'description' => $task['description'],
                'due_date' => now()->addDays($dayNumber)->format('Y-m-d'),
                'assigned_to' => $byWork[$i % $byWork->count()]->id, // the members take turns
            ];
        }

        // Two empty rows for the admin's own tasks
        for ($i = 0; $i < 2; $i++) {
            $rows[] = [
                'selected' => null,
                'title' => '',
                'description' => '',
                'due_date' => now()->addDays($days)->format('Y-m-d'),
                'assigned_to' => $byWork[0]->id,
            ];
        }

        return $rows;
    }

    /** The website is delivered: no new tasks. */
    private function projectClosed(Project $project): RedirectResponse
    {
        return redirect()->route('admin.projects.show', $project)->with('error', 'Tasks can be added only to a running project.');
    }

    /** Rows without a title are dropped; no row left means no draft. */
    private function saveDraft(Project $project, array $rows): void
    {
        $draft = [];
        foreach ($rows as $row) {
            if (filled($row['title'] ?? null)) {
                $draft[] = $row;
            }
        }

        $project->task_draft = $draft ? json_encode($draft) : null;
        $project->save();
    }
}
