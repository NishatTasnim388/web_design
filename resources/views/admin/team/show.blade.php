{{--
    One team member: GET /admin/team/{id} (Admin\TeamController@show gives $member, $tasks, $stats, $projects)
    Top: numbers. Left: the projects and all tasks of this member. Right: edit form, activate / deactivate.
--}}
@extends('layouts.dashboard')

@section('title', $member->name)

@section('content')
    <div class="mb-6">
        <a href="{{ route('admin.team.index') }}" class="mb-3 inline-flex items-center gap-1 text-sm text-gray-500 hover:text-gray-700"><x-icon name="arrow-left" class="h-4 w-4" /> All team members</a>
        <h1 class="page-title flex flex-wrap items-center gap-3">
            <x-page-icon name="user" color="emerald" />
            <span class="min-w-0">{{ $member->name }}</span>
            <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $member->isActive() ? 'bg-green-50 text-green-700' : 'bg-gray-100 text-gray-600' }}">{{ $member->isActive() ? 'Active' : 'Deactivated' }}</span>
        </h1>
        <p class="page-subtitle">{{ $member->skill ?: 'Team member' }} · {{ $member->email }} · {{ $member->phone }} · joined {{ $member->created_at->format('d M Y') }}</p>
    </div>

    <div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-5">
        <x-stat-card label="All tasks" :value="$stats['total']" icon="tasks" color="brand" />
        <x-stat-card label="Approved (done)" :value="$stats['approved']" icon="check-circle" color="green" />
        <x-stat-card label="Open" :value="$stats['open']" icon="clipboard" color="sky" />
        <x-stat-card label="Waiting for review" :value="$stats['waiting']" icon="inbox" color="amber" />
        <x-stat-card label="Late" :value="$stats['late']" icon="x-circle" color="amber" />
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="min-w-0 space-y-6 lg:col-span-2">

            {{-- Projects this member worked on --}}
            <div class="card overflow-hidden">
                <h2 class="card-header font-semibold text-gray-900">Projects</h2>
                @if ($projects->isEmpty())
                    <p class="px-6 py-8 text-center text-sm text-gray-500">No project yet. Give this member a task from a project page.</p>
                @else
                    <ul class="divide-y divide-line">
                        @foreach ($projects as $row)
                            <li class="flex flex-wrap items-center justify-between gap-3 px-6 py-4">
                                <div class="min-w-0">
                                    <a href="{{ route('admin.projects.show', $row['project']) }}" class="font-semibold text-gray-900 hover:text-brand-700">{{ $row['project']->title }}</a>
                                    <p class="text-xs text-gray-500">{{ $row['project']->order->customer->name }} · order #{{ $row['project']->order_id }} · {{ $row['project']->order->status }}</p>
                                </div>
                                <p class="text-sm text-gray-600">{{ $row['approved'] }} of {{ $row['tasks'] }} tasks done</p>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

            {{-- All tasks --}}
            <div class="card overflow-hidden">
                <h2 class="card-header font-semibold text-gray-900">Tasks</h2>
                @if ($tasks->isEmpty())
                    <p class="px-6 py-8 text-center text-sm text-gray-500">No tasks yet.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[560px] text-left text-sm">
                            <thead class="border-b border-line bg-tint text-xs uppercase tracking-wide text-gray-500">
                                <tr>
                                    <th class="px-6 py-3 font-medium">Task</th>
                                    <th class="px-6 py-3 font-medium">Project</th>
                                    <th class="px-6 py-3 font-medium">Due</th>
                                    <th class="px-6 py-3 font-medium">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line">
                                @foreach ($tasks as $task)
                                    <tr class="even:bg-soft">
                                        <td class="px-6 py-3 font-medium text-gray-900">{{ $task->title }}</td>
                                        <td class="px-6 py-3"><a href="{{ route('admin.projects.show', $task->project) }}" class="text-brand-600 hover:text-brand-700">Order #{{ $task->project->order_id }}</a></td>
                                        <td class="px-6 py-3 {{ $task->isOverdue() ? 'font-semibold text-red-600' : 'text-gray-600' }}">{{ $task->due_date->format('d M Y') }}</td>
                                        <td class="px-6 py-3"><x-task-status :task="$task" /></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>

        {{-- Edit --}}
        <div class="card h-fit border-t-4 border-t-emerald-500 p-6">
            <h2 class="font-semibold text-gray-900">Edit team member</h2>
            <form method="POST" action="{{ route('admin.team.update', $member) }}" class="mt-5" novalidate>
                @csrf
                @method('PUT')
                <x-form-input label="Full name" name="name" :value="$member->name" />
                <x-form-input label="Email" name="email" type="email" :value="$member->email" />
                <x-form-input label="Phone" name="phone" :value="$member->phone" />
                <x-form-input label="Skill (optional)" name="skill" :value="$member->skill" />
                <x-form-input label="New password (leave empty to keep the old one)" name="password" type="password" generate autocomplete="new-password" />
                <button type="submit" class="btn btn-primary w-full">Save</button>
            </form>

            <div class="mt-5 border-t border-line pt-5">
                @if ($member->isActive())
                    <form method="POST" action="{{ route('admin.team.deactivate', $member) }}"
                          onsubmit="return confirm(@js('Deactivate ' . $member->name . '? They will not be able to log in.'))">
                        @csrf
                        <button type="submit" class="btn btn-outline w-full">Deactivate</button>
                    </form>
                @else
                    <form method="POST" action="{{ route('admin.team.activate', $member) }}">
                        @csrf
                        <button type="submit" class="btn btn-primary w-full">Activate</button>
                    </form>
                @endif
            </div>
        </div>
    </div>
@endsection
