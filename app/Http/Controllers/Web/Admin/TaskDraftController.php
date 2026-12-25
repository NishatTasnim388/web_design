<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Services\TaskSuggestionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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

        $members = User::where('role', User::ROLE_TEAM_MEMBER)->where('status', 'active')->orderBy('name')->get();
        if ($members->isEmpty()) {
            return redirect()->route('admin.projects.show', $project)->with('error', 'Add an active team member first.');
        }

        // What the admin just typed (after an error), or else the saved draft
        $saved = $request->boolean('new') ? null : json_decode((string) $project->task_draft, true);
        $rows = $request->old('tasks') ?: $saved;
        $fromAi = (bool) $request->old('from_ai');

        if (! $rows) {
            $answer = $suggestions->suggest($project->order);
            $fromAi = $answer['fromAi'];

            // The member with the least unfinished work comes first
            $byWork = $members->sortBy(fn ($member) => Task::where('assigned_to', $member->id)->where('status', '!=', Task::APPROVED)->count())->values();
            $existing = $project->tasks()->pluck('title')->map(fn ($title) => strtolower($title))->all();

            // Due dates are spread from today to the deadline of the order
            $deadline = $project->order->deadline;
            $days = $deadline && $deadline->isFuture() ? (int) ceil(now()->diffInDays($deadline)) : 14;

            $rows = [];
            foreach ($answer['tasks'] as $i => $task) {
                $rows[] = [
                    'selected' => in_array(strtolower($task['title']), $existing) ? null : 1, // not the same task twice
                    'title' => $task['title'],
                    'description' => $task['description'],
                    'due_date' => now()->addDays(max(1, (int) ceil($days * ($i + 1) / count($answer['tasks']))))->format('Y-m-d'),
                    'assigned_to' => $byWork[$i % $byWork->count()]->id,
                ];
            }
            // Two empty rows for the admin's own tasks
            for ($i = 0; $i < 2; $i++) {
                $rows[] = ['selected' => null, 'title' => '', 'description' => '', 'due_date' => now()->addDays($days)->format('Y-m-d'), 'assigned_to' => $byWork[0]->id];
            }
        }

        return view('admin.tasks.suggest', ['project' => $project, 'members' => $members, 'rows' => $rows, 'fromAi' => $fromAi, 'isSaved' => (bool) $saved]);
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
        $chosen = array_filter((array) $request->input('tasks'), fn ($row) => ! empty($row['selected']));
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
        $this->saveDraft($project, array_diff_key((array) $request->input('tasks'), $chosen));

        return redirect()->route('admin.projects.show', $project)->with('success', count($chosen).' task(s) added.');
    }

    /** The website is delivered: no new tasks. */
    private function projectClosed(Project $project): RedirectResponse
    {
        return redirect()->route('admin.projects.show', $project)->with('error', 'Tasks can be added only to a running project.');
    }

    /** Rows without a title are dropped; no row left means no draft. */
    private function saveDraft(Project $project, array $rows): void
    {
        $rows = array_values(array_filter($rows, fn ($row) => filled($row['title'] ?? null)));
        $project->task_draft = $rows ? json_encode($rows) : null;
        $project->save();
    }
}
