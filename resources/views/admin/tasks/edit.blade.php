{{--
    Edit a task: GET /admin/tasks/{id}/edit  (plan Day 29: change the details or give it to another member)
    TaskController@edit gives $task, $project and $members.
    After an error the boxes show what the admin typed (old()); otherwise the saved values.
--}}
@extends('layouts.dashboard')

@section('title', 'Edit task')

@section('content')
    <a href="{{ route('admin.projects.show', $project) }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-gray-500 hover:text-gray-900">
        <x-icon name="arrow-left" class="h-4 w-4" /> {{ $project->title }}
    </a>

    {{-- max-w-2xl: the title and status line up with the form below --}}
    <div class="mb-6 mt-3 flex max-w-2xl flex-wrap items-center justify-between gap-3">
        <h1 class="page-title flex items-center gap-3"><x-page-icon name="tasks" color="pink" /> <span class="min-w-0">Edit task</span></h1>
        <x-task-status :task="$task" />
    </div>

    <div class="card max-w-2xl border-t-4 border-t-pink-500 p-6 sm:p-8">
        {{-- PUT: an HTML form can only send POST, so @method('PUT') adds a hidden field --}}
        <form method="POST" action="{{ route('admin.tasks.update', $task) }}" enctype="multipart/form-data" novalidate>
            @csrf
            @method('PUT')

            <x-form-input label="Title" name="title" :value="$task->title" />

            <div class="mb-5">
                <label for="description" class="form-label">Description</label>
                <textarea id="description" name="description" rows="5"
                          class="form-field {{ $errors->has('description') ? 'border-red-400 bg-red-50/40' : 'border-gray-300' }}">{{ old('description', $task->description) }}</textarea>
                @error('description')
                    <p class="form-error">{{ $message }}</p>
                @enderror
            </div>

            {{-- Files of this task: tick "Remove" to delete one, or add new ones below --}}
            @if ($task->attachments->isNotEmpty())
                <div class="mb-5">
                    <p class="form-label">Files of this task</p>
                    <ul class="space-y-2">
                        @foreach ($task->attachments as $file)
                            <li class="flex items-center justify-between gap-3 rounded-xl border border-line p-3 text-sm">
                                <a href="{{ route('attachments.show', $file) }}" target="_blank" rel="noopener" class="min-w-0 flex-1 truncate font-medium text-brand-700 hover:underline">
                                    {{ $file->original_name }} <span class="text-xs font-normal text-gray-400">· {{ $file->sizeLabel() }}</span>
                                </a>
                                <label class="flex shrink-0 items-center gap-2 text-xs text-gray-600">
                                    <input type="checkbox" name="remove_files[]" value="{{ $file->id }}" class="rounded border-gray-300"> Remove
                                </label>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
            <x-file-drop :label="$task->attachments->isNotEmpty() ? 'Add more files (optional)' : 'Files (optional)'" hint="A PDF brief, a Word file, a design or pictures. Up to 5 files in all, 10 MB each." />

            <div class="grid gap-x-4 sm:grid-cols-2">
                <x-form-input label="Due date" name="due_date" type="date" :value="$task->due_date->format('Y-m-d')" />

                <div class="mb-5">
                    <label for="assigned_to" class="form-label">Assigned to</label>
                    <select id="assigned_to" name="assigned_to"
                            class="form-field {{ $errors->has('assigned_to') ? 'border-red-400 bg-red-50/40' : 'border-gray-300' }}">
                        @foreach ($members as $member)
                            <option value="{{ $member->id }}" @selected(old('assigned_to', $task->assigned_to) == $member->id)>
                                {{ $member->name }}{{ $member->skill ? ' · ' . $member->skill : '' }} · {{ $member->open_tasks_count }} open {{ $member->open_tasks_count == 1 ? 'task' : 'tasks' }}{{ $member->isActive() ? '' : ' (deactivated)' }}
                            </option>
                        @endforeach
                    </select>
                    @error('assigned_to')
                        <p class="form-error">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <p class="mb-5 text-sm text-gray-500">Progress: <strong class="text-gray-900">{{ $task->progress }}%</strong> (the team member updates it).</p>

            <div class="flex flex-wrap gap-3">
                <button type="submit" class="btn btn-primary">Save changes</button>
                <a href="{{ route('admin.projects.show', $project) }}" class="btn btn-outline">Cancel</a>
            </div>
        </form>
    </div>
@endsection
