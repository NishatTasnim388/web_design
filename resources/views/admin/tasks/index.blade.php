{{--
    Tasks page for the admin: GET /admin/tasks  (Admin\TaskListController@index)
    Every task of every project in one place. Work waiting for review comes first.
    Each task card has all its actions (review, show to the customer, edit, more work), and
    "New task" on the right adds a task to any running project.
--}}
@extends('layouts.dashboard')

@section('title', 'Tasks')

@section('content')
    <div class="mb-6 flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="page-title flex items-center gap-3"><x-page-icon name="tasks" color="sky" /> <span class="min-w-0">Tasks</span></h1>
            <p class="page-subtitle">All tasks of all projects. Review handed-in work, show it to the customer, or add a new task.</p>
        </div>
        <a href="#new-task" class="btn btn-primary"><x-icon name="plus" class="h-4 w-4" /> New task</a>
    </div>

    {{-- Tabs --}}
    <div class="mb-4 flex flex-wrap gap-2">
        @foreach (\App\Http\Controllers\Web\Admin\TaskListController::TABS as $key => $name)
            <a href="{{ route('admin.tasks.index', ['show' => $key, 'member' => $memberId, 'project' => $projectId]) }}"
               class="rounded-full border px-4 py-1.5 text-sm font-semibold {{ $show == $key ? 'border-brand-600 bg-brand-600 text-white' : 'border-line bg-white text-gray-600 hover:border-brand-300' }}">
                {{ $name }}
                <span class="{{ $show == $key ? 'text-white/80' : ($key == 'review' && $counts[$key] > 0 ? 'rounded-full bg-red-500 px-1.5 text-white' : 'text-gray-400') }}">{{ $counts[$key] }}</span>
            </a>
        @endforeach
    </div>

    {{-- Filters: a GET form, so the choice goes into the address --}}
    <form method="GET" action="{{ route('admin.tasks.index') }}" class="mb-6 flex flex-wrap items-end gap-3">
        <input type="hidden" name="show" value="{{ $show }}">
        <div>
            <label for="member" class="mb-1 block text-xs font-medium text-gray-500">Team member</label>
            <select id="member" name="member" onchange="this.form.submit()" class="form-field w-auto border-gray-300 py-2">
                <option value="">All team members</option>
                @foreach ($members as $m)
                    <option value="{{ $m->id }}" @selected($memberId == $m->id)>{{ $m->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="project" class="mb-1 block text-xs font-medium text-gray-500">Project</label>
            <select id="project" name="project" onchange="this.form.submit()" class="form-field w-auto max-w-xs border-gray-300 py-2">
                <option value="">All projects</option>
                @foreach ($projects as $p)
                    <option value="{{ $p->id }}" @selected($projectId == $p->id)>#{{ $p->order_id }} · {{ $p->title }}</option>
                @endforeach
            </select>
        </div>
        @if ($memberId || $projectId)
            <a href="{{ route('admin.tasks.index', ['show' => $show]) }}" class="pb-2 text-sm font-semibold text-brand-600 hover:text-brand-700">Clear filters</a>
        @endif
    </form>

    <div class="grid gap-6 lg:grid-cols-3">
        {{-- Tasks --}}
        <div class="min-w-0 space-y-3 lg:col-span-2">
            @forelse ($tasks as $task)
                <x-admin-task-card :task="$task" :order="$task->project->order" show-project />
            @empty
                <div class="card px-6 py-14 text-center">
                    <x-icon name="check-circle" class="mx-auto h-10 w-10 text-gray-300" />
                    <p class="mt-3 font-medium text-gray-700">{{ $show == 'review' ? 'Nothing to review right now' : 'No tasks here' }}</p>
                    <p class="mt-1 text-sm text-gray-500">{{ $show == 'review' ? 'When a team member submits work, it shows up here.' : 'Add a task with the form, or change the filters.' }}</p>
                </div>
            @endforelse
        </div>

        {{-- New task: choose the project, then the same fields as on the project page --}}
        <div id="new-task" class="card h-fit border-t-4 border-t-orange-400 p-6">
            <h2 class="font-semibold text-gray-900">New task</h2>
            <p class="mb-5 mt-1 text-sm text-gray-500">Choose the project and the team member.</p>

            @if ($runningProjects->isEmpty())
                <p class="rounded-lg bg-soft p-3 text-sm text-gray-600">There is no running project. A project starts by itself when a customer pays the 30% advance.</p>
            @elseif ($members->isEmpty())
                <p class="rounded-lg bg-amber-50 p-3 text-sm text-amber-800">
                    There is no active team member. <a href="{{ route('admin.team.index') }}" class="font-semibold underline">Add one on the Team page</a> first.
                </p>
            @else
                <form method="POST" action="{{ route('admin.tasks.store-any') }}" enctype="multipart/form-data" novalidate>
                    @csrf
                    <div class="mb-5">
                        <label for="project_id" class="form-label">Project</label>
                        <select id="project_id" name="project_id" class="form-field {{ $errors->has('project_id') ? 'border-red-400 bg-red-50/40' : 'border-gray-300' }}">
                            <option value="">-- Choose a project --</option>
                            @foreach ($runningProjects as $p)
                                <option value="{{ $p->id }}" @selected(old('project_id', $projectId) == $p->id)>#{{ $p->order_id }} · {{ $p->title }}</option>
                            @endforeach
                        </select>
                        @error('project_id')
                            <p class="form-error">{{ $message }}</p>
                        @enderror
                    </div>
                    <x-form-input label="Title" name="title" placeholder="e.g. Design the home page" />
                    <x-form-textarea label="Description" name="description" rows="3" hint="What exactly should be done? Write it here, or attach a file below." />
                    <x-file-drop label="Files (optional)" hint="A PDF brief, a design or pictures. Up to 5 files, 10 MB each." />
                    <x-form-input label="Due date" name="due_date" type="date" :min="now()->format('Y-m-d')" />

                    <div class="mb-5">
                        <label for="assigned_to" class="form-label">Assign to</label>
                        <select id="assigned_to" name="assigned_to" class="form-field {{ $errors->has('assigned_to') ? 'border-red-400 bg-red-50/40' : 'border-gray-300' }}">
                            <option value="">-- Choose a team member --</option>
                            @foreach ($members as $member)
                                <option value="{{ $member->id }}" @selected(old('assigned_to') == $member->id)>
                                    {{ $member->name }}{{ $member->skill ? ' · ' . $member->skill : '' }} · {{ $member->open_tasks_count }} open {{ $member->open_tasks_count == 1 ? 'task' : 'tasks' }}
                                </option>
                            @endforeach
                        </select>
                        @error('assigned_to')
                            <p class="form-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <button type="submit" class="btn btn-primary w-full"><x-icon name="plus" class="h-4 w-4" /> Add task</button>
                </form>
            @endif
        </div>
    </div>
@endsection
