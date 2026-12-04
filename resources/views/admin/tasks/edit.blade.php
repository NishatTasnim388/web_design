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
        <form method="POST" action="{{ route('admin.tasks.update', $task) }}" novalidate>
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

            <div class="grid gap-x-4 sm:grid-cols-2">
                <x-form-input label="Due date" name="due_date" type="date" :value="$task->due_date->format('Y-m-d')" />

                <div class="mb-5">
                    <label for="assigned_to" class="form-label">Assigned to</label>
                    <select id="assigned_to" name="assigned_to"
                            class="form-field {{ $errors->has('assigned_to') ? 'border-red-400 bg-red-50/40' : 'border-gray-300' }}">
                        @foreach ($members as $member)
                            <option value="{{ $member->id }}" @selected(old('assigned_to', $task->assigned_to) == $member->id)>
                                {{ $member->name }}{{ $member->isActive() ? '' : ' (deactivated)' }}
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
