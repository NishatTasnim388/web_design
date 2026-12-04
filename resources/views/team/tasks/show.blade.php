{{--
    One task for the team member: GET /team/tasks/{id}  (plan Day 30)
    Team\TaskController@show gives $task, $project and $order.
    Left: the task, the customer's requirements and files. Right: update the status and progress.
--}}
@extends('layouts.dashboard')

@section('title', $task->title)

@section('content')
    <a href="{{ route('team.dashboard') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-gray-500 hover:text-gray-900">
        <x-icon name="arrow-left" class="h-4 w-4" /> My tasks
    </a>

    <div class="mb-6 mt-3 flex flex-wrap items-start justify-between gap-3">
        <div class="min-w-0">
            <h1 class="page-title flex items-center gap-3"><x-page-icon name="tasks" color="emerald" /> <span class="min-w-0">{{ $task->title }}</span></h1>
            <p class="page-subtitle">{{ $project->title }} · Order #{{ $order->id }}</p>
        </div>
        <x-task-status :task="$task" />
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="min-w-0 space-y-6 lg:col-span-2">

            {{-- 1. The task --}}
            <div class="card p-5 sm:p-6">
                <dl class="grid grid-cols-2 gap-4">
                    <x-info-item label="Due date" :value="$task->due_date->format('d M Y') . ($task->isOverdue() ? ' (late)' : '')" />
                    <x-info-item label="Project deadline" :value="$order->deadline ? $order->deadline->format('d M Y') : '-'" />
                </dl>
                <h2 class="mt-6 font-semibold text-gray-900">What to do</h2>
                <p class="mt-2 whitespace-pre-line leading-relaxed text-gray-600">{{ $task->description }}</p>

                @if ($task->correction_note)
                    <div class="mt-5 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                        <strong>Corrections from the admin:</strong> {{ $task->correction_note }}
                    </div>
                @endif
            </div>

            {{-- 2. What the customer wants, with the files they attached --}}
            <div class="card p-5 sm:p-6">
                <h2 class="font-semibold text-gray-900">Customer's requirements</h2>
                <p class="mt-1 text-sm text-gray-500">{{ $order->service->name }}</p>
                <p class="mt-3 whitespace-pre-line leading-relaxed text-gray-600">{{ $order->requirements }}</p>
                @if ($order->reference_links)
                    <h3 class="mt-5 text-sm font-semibold text-gray-900">Reference links</h3>
                    <p class="mt-1 whitespace-pre-line break-words text-sm text-gray-600">{{ $order->reference_links }}</p>
                @endif
                <h3 class="mb-3 mt-5 text-sm font-semibold text-gray-900">Attachments</h3>
                <x-attachment-list :attachments="$order->attachments" />
            </div>
        </div>

        {{-- 3. Update progress. On a phone it comes first (order-first): it is what the member does here. --}}
        <div class="card order-first h-fit border-t-4 border-t-emerald-500 p-6 lg:order-none">
            <h2 class="font-semibold text-gray-900">My progress</h2>
            <x-progress-bar :value="$task->progress" class="mt-3" />

            @if ($task->memberCanUpdate())
                <form method="POST" action="{{ route('team.tasks.progress', $task) }}" class="mt-6" novalidate>
                    @csrf

                    <div class="mb-5">
                        <label for="status" class="form-label">Status</label>
                        <select id="status" name="status" class="form-field border-gray-300">
                            @foreach (\App\Models\Task::MEMBER_STATUSES as $status)
                                <option value="{{ $status }}" @selected(old('status', $task->status) == $status)>{{ $status }}</option>
                            @endforeach
                        </select>
                        @error('status')
                            <p class="form-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="mb-5">
                        <label for="progress" class="form-label">Progress: <span id="progress-value">{{ old('progress', $task->progress) }}</span>%</label>
                        {{-- A slider from 0 to 100 in steps of 5; app.js shows the number while sliding --}}
                        <input id="progress" name="progress" type="range" min="0" max="100" step="5"
                               value="{{ old('progress', $task->progress) }}" class="w-full accent-brand-600">
                        @error('progress')
                            <p class="form-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <button type="submit" class="btn btn-primary w-full">Save progress</button>
                </form>
                <p class="mt-4 text-xs text-gray-400">When the work is finished, you will submit it for review (coming next).</p>
            @else
                <p class="mt-5 rounded-lg bg-soft p-3 text-sm text-gray-600">
                    This task is {{ strtolower($task->status) }}, so the progress cannot be changed now.
                </p>
            @endif
        </div>
    </div>
@endsection
