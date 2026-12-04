{{--
    One project for the admin: GET /admin/projects/{id}  (plan Day 28-29)
    ProjectController@show gives $project, $order, $tasks (with assignee) and $members (active team members).
    Left: the status of every task. Right: "Add task" with the "Assign to" list.
--}}
@extends('layouts.dashboard')

@section('title', $project->title)

@section('content')
    <a href="{{ route('admin.projects.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-gray-500 hover:text-gray-900">
        <x-icon name="arrow-left" class="h-4 w-4" /> All projects
    </a>

    {{-- 1. Title, order and overall progress --}}
    <div class="mb-6 mt-3 flex flex-wrap items-start justify-between gap-3">
        <div class="min-w-0">
            <h1 class="page-title flex items-center gap-3"><x-page-icon name="briefcase" color="sky" /> <span class="min-w-0">{{ $project->title }}</span></h1>
            <p class="page-subtitle">
                <a href="{{ route('admin.orders.show', $order) }}" class="font-medium text-brand-600 hover:text-brand-700">Order #{{ $order->id }}</a>
                · {{ $order->customer->name }} · started {{ $project->start_date->format('d M Y') }}
                @if ($order->deadline)
                    · deadline {{ $order->deadline->format('d M Y') }}
                @endif
            </p>
        </div>
        <x-status-badge :order="$order" />
    </div>

    @php
        // How many tasks are in each status, e.g. ['To Do' => 2, 'In Progress' => 1, ...]
        $counts = [];
        foreach (\App\Models\Task::STATUSES as $status) {
            $counts[$status] = $tasks->where('status', $status)->count();
        }
    @endphp

    <div class="card mb-6 p-5 sm:p-6">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="font-semibold text-gray-900">Overall progress</h2>
            <p class="text-sm text-gray-500">{{ $tasks->count() }} {{ $tasks->count() == 1 ? 'task' : 'tasks' }}</p>
        </div>
        <x-progress-bar :value="$project->progress()" class="mt-3" />
        <div class="mt-4 flex flex-wrap gap-2">
            @foreach ($counts as $status => $count)
                <span class="rounded-full border border-line px-2.5 py-1 text-xs text-gray-600">{{ $status }}: <strong class="text-gray-900">{{ $count }}</strong></span>
            @endforeach
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">

        {{-- 2. Tasks --}}
        <div class="min-w-0 space-y-3 lg:col-span-2">
            @forelse ($tasks as $task)
                <div class="card p-4 sm:p-5 {{ $task->statusAccent() }}">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0">
                            <h3 class="font-semibold text-gray-900">{{ $task->title }}</h3>
                            <p class="mt-0.5 text-sm text-gray-500">
                                {{ $task->assignee->name }}
                                @if (! $task->assignee->isActive())
                                    <span class="text-amber-600">(deactivated)</span>
                                @endif
                                ·
                                <span class="{{ $task->isOverdue() ? 'font-semibold text-red-600' : '' }}">
                                    due {{ $task->due_date->format('d M Y') }}{{ $task->isOverdue() ? ' (late)' : '' }}
                                </span>
                            </p>
                        </div>
                        <x-task-status :task="$task" />
                    </div>

                    <p class="mt-3 line-clamp-2 whitespace-pre-line text-sm text-gray-600">{{ $task->description }}</p>
                    <x-progress-bar :value="$task->progress" class="mt-4" />

                    <div class="mt-4 flex flex-wrap justify-end gap-2 border-t border-line pt-3">
                        @if ($task->status != 'Approved')
                            <a href="{{ route('admin.tasks.edit', $task) }}" class="btn btn-outline px-3 py-1.5 text-xs">Edit / re-assign</a>
                            {{-- DELETE: an HTML form can only send POST, so @method('DELETE') adds a hidden field --}}
                            <form method="POST" action="{{ route('admin.tasks.destroy', $task) }}"
                                  onsubmit="return confirm(@js('Delete the task "' . $task->title . '"?'))">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn px-3 py-1.5 text-xs text-red-600 hover:bg-red-50">Delete</button>
                            </form>
                        @else
                            <span class="text-xs text-gray-400">Approved tasks cannot be changed.</span>
                        @endif
                    </div>
                </div>
            @empty
                <div class="card px-6 py-14 text-center">
                    <x-icon name="tasks" class="mx-auto h-10 w-10 text-gray-300" />
                    <p class="mt-3 text-gray-500">No tasks yet. Add the first task with the form.</p>
                </div>
            @endforelse

            {{-- The customer's requirements and files, to plan the tasks --}}
            <details class="card p-5 sm:p-6">
                <summary class="cursor-pointer font-semibold text-gray-900">Customer's requirements and files</summary>
                <p class="mt-3 whitespace-pre-line text-sm leading-relaxed text-gray-600">{{ $order->requirements }}</p>
                <div class="mt-4">
                    <x-attachment-list :attachments="$order->attachments" />
                </div>
            </details>
        </div>

        {{-- 3. Add task --}}
        <div class="card h-fit border-t-4 border-t-orange-400 p-6">
            <h2 class="font-semibold text-gray-900">Add task</h2>
            <p class="mb-5 mt-1 text-sm text-gray-500">Each task goes to one team member.</p>

            @if ($members->isEmpty())
                <p class="rounded-lg bg-amber-50 p-3 text-sm text-amber-800">
                    There is no active team member. <a href="{{ route('admin.team.index') }}" class="font-semibold underline">Add one on the Team page</a> first.
                </p>
            @else
                <form method="POST" action="{{ route('admin.tasks.store', $project) }}" novalidate>
                    @csrf
                    <x-form-input label="Title" name="title" placeholder="e.g. Design the home page" />
                    <x-form-textarea label="Description" name="description" rows="4" hint="What exactly should be done?" />
                    <x-form-input label="Due date" name="due_date" type="date" :min="now()->format('Y-m-d')" />

                    <div class="mb-5">
                        <label for="assigned_to" class="form-label">Assign to</label>
                        <select id="assigned_to" name="assigned_to"
                                class="form-field {{ $errors->has('assigned_to') ? 'border-red-400 bg-red-50/40' : 'border-gray-300' }}">
                            <option value="">-- Choose a team member --</option>
                            @foreach ($members as $member)
                                <option value="{{ $member->id }}" @selected(old('assigned_to') == $member->id)>
                                    {{ $member->name }}{{ $member->skill ? ' · ' . $member->skill : '' }}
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
