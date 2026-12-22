{{-- Draft task list: GET /admin/projects/{id}/suggest-tasks. Nothing is saved until the admin presses the button. --}}
@extends('layouts.dashboard')

@section('title', 'Suggest tasks')

@section('content')
    <a href="{{ route('admin.projects.show', $project) }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-gray-500 hover:text-gray-900">
        <x-icon name="arrow-left" class="h-4 w-4" /> {{ $project->title }}
    </a>
    <h1 class="page-title mb-2 mt-3 flex items-center gap-3"><x-page-icon name="tasks" color="pink" /> <span class="min-w-0">Suggested tasks</span></h1>
    <p class="mb-5 max-w-3xl text-sm text-gray-500">
        @if ($isSaved)
            This is your saved draft.
        @else
            {{ $fromAi ? 'Written by AI from the customer\'s requirements. Please check them.' : 'From the task list of the service "'.$project->order->service->name.'".' }}
        @endif
        Change anything, tick the tasks you want, then add them. "Save draft" keeps the list for later.
    </p>
    <div class="mb-5 flex flex-wrap gap-3">
        <a href="{{ route('admin.services.edit', $project->order->service) }}" class="btn btn-outline px-3 py-1.5 text-xs">Edit the service's task list</a>
        <a href="{{ route('admin.tasks.suggest', [$project, 'new' => 1]) }}" class="btn btn-outline px-3 py-1.5 text-xs">Start a new list</a>
    </div>

    <details class="card mb-5 max-w-3xl p-5">
        <summary class="cursor-pointer font-semibold text-gray-900">Customer's requirements and files</summary>
        <p class="mt-3 whitespace-pre-line text-sm text-gray-600">{{ $project->order->requirementsText() }}</p>
        <div class="mt-4"><x-attachment-list :attachments="$project->order->attachments" /></div>
    </details>

    @if ($errors->any())
        <p class="form-error mb-4">{{ $errors->first() }}</p>
    @endif

    <form method="POST" action="{{ route('admin.tasks.suggest.store', $project) }}" class="max-w-3xl" novalidate>
        @csrf
        <input type="hidden" name="from_ai" value="{{ $fromAi ? 1 : 0 }}">

        @php
            $rows = array_values($rows);
            $empty = count(array_filter($rows, fn ($r) => empty($r['title'])));
            for (; $empty < 2; $empty++) {
                $rows[] = ['title' => '', 'description' => '', 'due_date' => now()->addWeek()->format('Y-m-d'), 'assigned_to' => $members[0]->id];
            }
        @endphp
        @foreach ($rows as $i => $row)
            <div class="card mb-3 p-5">
                <label class="mb-3 flex items-center gap-2 text-sm font-semibold text-gray-900">
                    <input type="checkbox" name="tasks[{{ $i }}][selected]" value="1" @checked(! empty($row['selected'])) class="h-4 w-4 rounded border-gray-300">
                    {{ ! empty($row['title']) ? 'Add this task' : 'My own task' }}
                </label>
                <input type="text" name="tasks[{{ $i }}][title]" value="{{ $row['title'] }}" placeholder="Title" aria-label="Title" class="form-field mb-2 border-gray-300">
                <textarea name="tasks[{{ $i }}][description]" rows="2" placeholder="What should be done?" aria-label="Description" class="form-field mb-2 border-gray-300">{{ $row['description'] }}</textarea>
                <div class="grid gap-2 sm:grid-cols-2">
                    <input type="date" name="tasks[{{ $i }}][due_date]" value="{{ $row['due_date'] }}" aria-label="Due date" class="form-field border-gray-300">
                    <select name="tasks[{{ $i }}][assigned_to]" aria-label="Assign to" class="form-field border-gray-300">
                        @foreach ($members as $member)
                            <option value="{{ $member->id }}" @selected($row['assigned_to'] == $member->id)>{{ $member->name }}{{ $member->skill ? ' · '.$member->skill : '' }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        @endforeach

        {{-- Stays at the bottom of the screen while scrolling, so the buttons are always in reach. The number counts the ticked tasks. --}}
        <div class="sticky bottom-16 z-10 -mx-2 flex flex-wrap items-center gap-3 rounded-2xl border border-line bg-white/95 p-3 shadow-lg backdrop-blur lg:bottom-4">
            <button type="submit" name="action" value="add" class="btn btn-primary">Add <span data-ticked>{{ count(array_filter($rows, fn ($r) => ! empty($r['selected']))) }}</span> selected tasks</button>
            <button type="submit" name="action" value="save" class="btn btn-outline">Save draft</button>
            <a href="{{ route('admin.projects.show', $project) }}" class="btn btn-outline">Cancel</a>
        </div>
    </form>
@endsection
