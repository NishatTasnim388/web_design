{{-- Team member's page: GET /team  (plan Day 30). Team\TaskController@index gives $tasks and $stats. --}}
@extends('layouts.dashboard')

@section('title', 'My Tasks')

@section('content')
    {{-- Welcome banner --}}
    <div class="relative mb-6 overflow-hidden rounded-2xl bg-gradient-to-br from-emerald-600 via-teal-600 to-sky-500 p-5 text-white sm:mb-8 sm:p-8">
        <div class="pointer-events-none absolute -right-12 -top-12 h-56 w-56 rounded-full bg-white/10 blur-2xl"></div>
        <p class="relative text-sm text-emerald-50">Team member</p>
        <h1 class="relative mt-1 text-xl font-bold sm:text-2xl md:text-3xl">My Tasks</h1>
        <p class="relative mt-2 max-w-xl text-sm text-emerald-50 sm:text-base">Hello {{ auth()->user()->name }}, these are the tasks the admin gave you.</p>
    </div>

    <div class="mb-8 grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
        <x-stat-card label="Open tasks" :value="$stats['open']" icon="tasks" />
        <x-stat-card label="In progress" :value="$stats['in_progress']" icon="clock" color="sky" />
        <x-stat-card label="Late" :value="$stats['late']" icon="info" color="amber" />
        <x-stat-card label="Approved" :value="$stats['approved']" icon="check-circle" color="green" />
    </div>

    @if ($tasks->isEmpty())
        <div class="card px-6 py-16 text-center">
            <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-brand-100 text-brand-700">
                <x-icon name="tasks" class="h-7 w-7" />
            </span>
            <h2 class="mt-5 text-lg font-semibold text-gray-900">No tasks yet</h2>
            <p class="mx-auto mt-2 max-w-sm text-gray-500">When the admin gives you a task, you will see it here with its due date.</p>
        </div>
    @else
        <div class="grid gap-4 lg:grid-cols-2">
            @foreach ($tasks as $task)
                <a href="{{ route('team.tasks.show', $task) }}"
                   class="card group block min-w-0 p-5 transition hover:shadow-lg hover:shadow-brand-600/10 {{ $task->statusAccent() }}">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="truncate text-xs font-medium text-gray-400">{{ $task->project->title }}</p>
                            <h2 class="mt-1 font-semibold text-gray-900">{{ $task->title }}</h2>
                        </div>
                        <x-task-status :task="$task" />
                    </div>
                    <p class="mt-2 text-sm {{ $task->isOverdue() ? 'font-semibold text-red-600' : 'text-gray-500' }}">
                        <x-icon name="calendar" class="-mt-0.5 mr-1 inline h-4 w-4" />
                        Due {{ $task->due_date->format('d M Y') }}{{ $task->isOverdue() ? ' (late)' : '' }}
                    </p>
                    <x-progress-bar :value="$task->progress" class="mt-4" />
                </a>
            @endforeach
        </div>
    @endif
@endsection
