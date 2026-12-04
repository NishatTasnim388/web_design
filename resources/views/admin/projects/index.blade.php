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

    @if ($projects->isEmpty())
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
                </a>
            @endforeach
        </div>
    @endif
@endsection
