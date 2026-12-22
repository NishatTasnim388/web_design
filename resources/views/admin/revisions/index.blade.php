{{--
    Customer feedback (was "Revisions center"): GET /admin/revisions
    Admin\RevisionController@index gives $revisions, $members (active team members), $counts and $show (the filter).
    Every request shows its type, the customer's words, the screenshots, the tasks made for it and who has them.
    Under a request that is not resolved the admin can add a task for a team member, or close it.
--}}
@extends('layouts.dashboard')

@section('title', 'Customer feedback')

@section('content')
    <div class="mb-6">
        <h1 class="page-title flex items-center gap-3"><x-page-icon name="clipboard" color="amber" /> <span class="min-w-0">Customer feedback</span></h1>
        <p class="page-subtitle">Everything customers tell us in one place: answers to the work we showed them, and their change requests and bug reports.</p>
    </div>

    {{-- 1. Answers to the work we showed (work updates): changes to send to the team member, replies to answer --}}
    <section class="mb-10">
        <div class="mb-3 flex flex-wrap items-center gap-2">
            <h2 class="font-display text-xl font-bold text-gray-900">Answers to the work we showed</h2>
            @if ($workFeedback->isNotEmpty())
                <span class="rounded-full bg-red-500 px-2 py-0.5 text-xs font-semibold text-white">{{ $workFeedback->count() }}</span>
            @endif
        </div>
        @forelse ($workFeedback as $update)
            <div class="mb-4">
                <p class="mb-1.5 text-sm text-gray-500">
                    <a href="{{ route('admin.projects.show', $update->task->project_id) }}#task-{{ $update->task_id }}" class="font-semibold text-brand-600 hover:text-brand-700">{{ $update->task->project->title }}</a>
                    · Order #{{ $update->task->project->order_id }}
                    · {{ $update->needsForwarding() ? 'asked for changes' : 'wrote a reply' }}
                </p>
                <x-work-update :update="$update" />
            </div>
        @empty
            <div class="card flex items-center gap-3 p-5 text-sm text-gray-500">
                <x-icon name="check-circle" class="h-5 w-5 text-green-500" /> Nothing to answer. When a customer asks for changes or replies to work we showed, it comes here.
            </div>
        @endforelse
    </section>

    {{-- 2. Change requests and bug reports (after the preview, or "Report a problem" on the order page) --}}
    <h2 class="mb-3 font-display text-xl font-bold text-gray-900">Change requests and bug reports</h2>

    {{-- Filter --}}
    <div class="mb-5 flex flex-wrap gap-2">
        @foreach (['all' => 'All', 'open' => 'Not assigned', 'assigned' => 'Assigned', 'resolved' => 'Resolved'] as $key => $name)
            <a href="{{ route('admin.revisions.index', ['show' => $key]) }}"
               class="rounded-full border px-4 py-1.5 text-sm font-semibold {{ $show == $key ? 'border-brand-600 bg-brand-600 text-white' : 'border-line bg-white text-gray-600 hover:border-brand-300' }}">
                {{ $name }} <span class="{{ $show == $key ? 'text-white/80' : 'text-gray-400' }}">{{ $counts[$key] }}</span>
            </a>
        @endforeach
    </div>

    @forelse ($revisions as $revision)
        @php
            $order = $revision->order;
            $project = $order->project;
            $label = $revision->statusLabel();
            $labelColor = $label == 'Open' ? 'bg-amber-100 text-amber-800' : ($label == 'Assigned' ? 'bg-sky-100 text-sky-800' : 'bg-green-100 text-green-800');
            $typeColor = $revision->type == 'Bug' ? 'bg-red-100 text-red-800' : 'bg-gray-100 text-gray-700';
        @endphp
        <div class="card mb-4 p-5 sm:p-6 {{ $label == 'Open' ? 'border-l-4 border-l-amber-500' : '' }}">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="font-semibold text-gray-900">
                        <a href="{{ route('admin.orders.show', $order) }}" class="hover:text-brand-700">Order #{{ $order->id }}</a>
                        · {{ $order->customer->name }}
                    </p>
                    <p class="text-sm text-gray-500">{{ $order->service->name }} · sent on {{ $revision->created_at->format('d M Y, H:i') }}</p>
                </div>
                <div class="flex gap-2">
                    <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $typeColor }}">{{ $revision->type }}</span>
                    <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $labelColor }}">{{ $label }}</span>
                </div>
            </div>

            <p class="mt-4 whitespace-pre-line rounded-xl bg-soft p-4 text-sm leading-relaxed text-gray-700">{{ $revision->comments }}</p>
            @if ($revision->page_url)
                <p class="mt-2 break-all text-xs text-gray-500">Page: <a href="{{ $revision->page_url }}" target="_blank" rel="noopener noreferrer" class="text-brand-600 hover:underline">{{ $revision->page_url }}</a></p>
            @endif
            <x-screenshots :attachments="$revision->attachments" />

            {{-- Who has this? --}}
            @if ($revision->tasks->isNotEmpty())
                <div class="mt-4 border-t border-line pt-4">
                    <p class="text-sm font-semibold text-gray-900">Tasks for this request</p>
                    <ul class="mt-2 space-y-1 text-sm text-gray-600">
                        @foreach ($revision->tasks as $task)
                            <li>
                                {{ $task->title }} · <strong>{{ $task->assignee->name }}</strong>
                                · <span class="text-gray-500">{{ $task->status }}, due {{ $task->due_date->format('d M') }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if ($project)
                <p class="mt-3 text-sm">
                    <a href="{{ route('admin.projects.show', $project) }}" class="font-semibold text-brand-600 hover:text-brand-700">Open the project</a>
                    <span class="text-gray-400">· {{ $project->tasks->where('status', '!=', 'Approved')->count() }} task(s) not approved yet</span>
                </p>
            @endif

            {{-- Add a task / close (only while the request is not resolved) --}}
            @if (! $revision->isResolved())
                <div class="mt-4 flex flex-wrap items-start gap-3 border-t border-line pt-4">
                    @if ($project)
                        <details class="w-full" @if ($errors->any() && old('revision') == $revision->id) open @endif>
                            <summary class="btn btn-outline inline-flex cursor-pointer px-3 py-2 text-sm"><x-icon name="plus" class="h-4 w-4" /> Give it to a team member</summary>
                            <form method="POST" action="{{ route('admin.revisions.task', $revision) }}" class="mt-4" novalidate>
                                @csrf
                                <input type="hidden" name="revision" value="{{ $revision->id }}">
                                @if ($members->isEmpty())
                                    <p class="rounded-lg bg-amber-50 p-3 text-sm text-amber-800">There is no active team member.</p>
                                @else
                                    <x-form-input label="Title" name="title" placeholder="e.g. Fix the contact form" />
                                    <x-form-textarea label="Description" name="description" rows="3" hint="What exactly should the team member do? (They also see the customer's text and screenshots.)" />
                                    <div class="grid gap-x-4 sm:grid-cols-2">
                                        <x-form-input label="Due date" name="due_date" type="date" :min="now()->format('Y-m-d')" />
                                        <div class="mb-5">
                                            <label for="assigned_to_{{ $revision->id }}" class="form-label">Assign to</label>
                                            <select id="assigned_to_{{ $revision->id }}" name="assigned_to" class="form-field border-gray-300">
                                                <option value="">-- Choose a team member --</option>
                                                @foreach ($members as $member)
                                                    <option value="{{ $member->id }}">{{ $member->name }}{{ $member->skill ? ' · ' . $member->skill : '' }}</option>
                                                @endforeach
                                            </select>
                                            @if (old('revision') == $revision->id)
                                                @error('assigned_to')
                                                    <p class="form-error">{{ $message }}</p>
                                                @enderror
                                            @endif
                                        </div>
                                    </div>
                                    <button type="submit" class="btn btn-primary">Add task</button>
                                @endif
                            </form>
                        </details>
                    @endif
                    <form method="POST" action="{{ route('admin.revisions.resolve', $revision) }}">
                        @csrf
                        <button type="submit" class="btn btn-outline px-3 py-2 text-sm">Mark as resolved</button>
                    </form>
                </div>
            @endif
        </div>
    @empty
        <div class="card px-6 py-14 text-center">
            <x-icon name="clipboard" class="mx-auto h-10 w-10 text-gray-300" />
            <p class="mt-3 text-gray-500">Nothing here.</p>
        </div>
    @endforelse
@endsection
