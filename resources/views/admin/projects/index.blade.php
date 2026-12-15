{{--
    Projects page for the admin: GET /admin/projects  (plan Day 29)
    ProjectController@index gives $projects (each with tasks_count).
--}}
@extends('layouts.dashboard')

@section('title', 'Projects')

@section('content')
    <div class="mb-8">
        <h1 class="page-title flex items-center gap-3"><x-page-icon name="briefcase" color="sky" /> <span class="min-w-0">Projects</span></h1>
        <p class="page-subtitle">One project per order, started after the 30% advance. Open a project to add tasks.</p>
    </div>

    {{-- Filters: a GET form, so the choice goes into the address (?status=Advance Paid&member=3) --}}
    <div class="mb-4"><x-search-box :action="route('admin.projects.index')" :q="$q" placeholder="Project or customer" :keep="['status' => $status, 'member' => $memberId]" /></div>

    <div id="live-results">
    <form method="GET" action="{{ route('admin.projects.index') }}" class="mb-6 flex flex-wrap items-end gap-3">
        <input type="hidden" name="q" value="{{ $q }}">
        <div>
            <label for="status" class="mb-1 block text-xs font-medium text-gray-500">Order status</label>
            <select id="status" name="status" onchange="this.form.submit()" class="form-field w-auto border-gray-300 py-2">
                <option value="">All statuses</option>
                @foreach ($statuses as $s)
                    <option value="{{ $s }}" @selected($status == $s)>{{ $s }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="member" class="mb-1 block text-xs font-medium text-gray-500">Team member</label>
            <select id="member" name="member" onchange="this.form.submit()" class="form-field w-auto border-gray-300 py-2">
                <option value="">All team members</option>
                @foreach ($members as $m)
                    <option value="{{ $m->id }}" @selected($memberId == $m->id)>{{ $m->name }}</option>
                @endforeach
            </select>
        </div>
        @if ($status || $memberId)
            <a href="{{ route('admin.projects.index') }}" class="pb-2 text-sm font-semibold text-brand-600 hover:text-brand-700">Clear filters</a>
        @endif
    </form>

    @if ($projects->isEmpty() && ($status || $memberId))
        <div class="card px-6 py-14 text-center">
            <p class="text-gray-500">No project matches these filters.</p>
        </div>
    @elseif ($projects->isEmpty())
        <div class="card px-6 py-16 text-center">
            <x-icon name="briefcase" class="mx-auto h-10 w-10 text-gray-300" />
            <p class="mt-3 text-gray-500">No projects yet.</p>
            <p class="mt-1 text-sm text-gray-400">Open an order with status "Advance Paid" and press "Start project".</p>
            <a href="{{ route('admin.orders.index', ['status' => 'Advance Paid']) }}" class="btn btn-primary mt-5">Orders with advance paid</a>
        </div>
    @else
        <div class="grid gap-4 lg:grid-cols-2">
            @foreach ($projects as $project)
                <a href="{{ route('admin.projects.show', $project) }}"
                   class="card group block min-w-0 p-5 transition hover:shadow-lg hover:shadow-brand-600/10 sm:p-6 {{ $project->order->statusAccent() }}">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-xs font-medium text-gray-400">Order #{{ $project->order_id }} · started {{ $project->start_date->format('d M Y') }}</p>
                            <h2 class="mt-1 truncate text-lg font-semibold text-gray-900">{{ $project->title }}</h2>
                        </div>
                        <x-status-badge :order="$project->order" />
                    </div>
                    <p class="mt-3 text-sm text-gray-500">
                        {{ $project->tasks_count }} {{ $project->tasks_count == 1 ? 'task' : 'tasks' }}
                        @if ($project->order->deadline)
                            · deadline {{ $project->order->deadline->format('d M Y') }}
                        @endif
                    </p>
                    <x-progress-bar :value="$project->progress()" class="mt-4" />

                    {{-- The status of the tasks: how many are in each status --}}
                    <div class="mt-3 flex flex-wrap gap-1.5">
                        @foreach (\App\Models\Task::STATUSES as $taskStatus)
                            @php
                                $count = $project->tasks->where('status', $taskStatus)->count();
                            @endphp
                            @if ($count > 0)
                                <span class="rounded-full px-2 py-0.5 text-xs font-medium {{ \App\Models\Task::STATUS_COLORS[$taskStatus] }}">{{ $taskStatus }}: {{ $count }}</span>
                            @endif
                        @endforeach
                    </div>
                    <p class="mt-2 truncate text-xs text-gray-400">
                        Team: {{ $project->tasks->pluck('assignee.name')->unique()->implode(', ') ?: 'no tasks yet' }}
                    </p>
                </a>
            @endforeach
        </div>
    @endif
    </div>
@endsection
