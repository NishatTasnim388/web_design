{{--
    Revision requests from customers: GET /admin/revisions  (plan Day 34)
    Admin\RevisionController@index gives $revisions (open ones first) and $members (active team members).
    Under every OPEN request the admin can add a correction task for a team member, which sends the work back to development.
--}}
@extends('layouts.dashboard')

@section('title', 'Revisions')

@section('content')
    <div class="mb-6">
        <h1 class="page-title flex items-center gap-3"><x-page-icon name="clipboard" color="amber" /> <span class="min-w-0">Customer revisions</span></h1>
        <p class="page-subtitle">What customers want changed after seeing the preview.</p>
    </div>

    @forelse ($revisions as $revision)
        @php
            $order = $revision->order;
            $project = $order->project;
            $isOpen = $revision->status == 'Open';
        @endphp
        <div class="card mb-4 p-5 sm:p-6 {{ $isOpen ? 'border-l-4 border-l-amber-500' : '' }}">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="font-semibold text-gray-900">
                        <a href="{{ route('admin.orders.show', $order) }}" class="hover:text-brand-700">Order #{{ $order->id }}</a>
                        · {{ $order->customer->name }}
                    </p>
                    <p class="text-sm text-gray-500">{{ $order->service->name }} · asked on {{ $revision->created_at->format('d M Y, H:i') }}</p>
                </div>
                <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $isOpen ? 'bg-amber-100 text-amber-800' : 'bg-green-100 text-green-800' }}">{{ $revision->status }}</span>
            </div>

            <p class="mt-4 whitespace-pre-line rounded-xl bg-soft p-4 text-sm leading-relaxed text-gray-700">{{ $revision->comments }}</p>

            @if ($project)
                <p class="mt-3 text-sm">
                    <a href="{{ route('admin.projects.show', $project) }}" class="font-semibold text-brand-600 hover:text-brand-700">Open the project</a>
                    <span class="text-gray-400">· {{ $project->tasks->where('status', '!=', 'Approved')->count() }} task(s) not approved yet</span>
                </p>
            @endif

            {{-- Correction task for this request (only while it is open) --}}
            @if ($isOpen && $project)
                <details class="mt-4 border-t border-line pt-4" @if ($errors->any() && old('revision') == $revision->id) open @endif>
                    <summary class="btn btn-outline inline-flex cursor-pointer px-3 py-2 text-sm"><x-icon name="plus" class="h-4 w-4" /> Add a correction task</summary>
                    <form method="POST" action="{{ route('admin.revisions.task', $revision) }}" class="mt-4" novalidate>
                        @csrf
                        <input type="hidden" name="revision" value="{{ $revision->id }}">
                        @if ($members->isEmpty())
                            <p class="rounded-lg bg-amber-50 p-3 text-sm text-amber-800">There is no active team member.</p>
                        @else
                            <x-form-input label="Title" name="title" placeholder="e.g. Change the header colour" />
                            <x-form-textarea label="Description" name="description" rows="3" hint="What exactly should be changed?" />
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
        </div>
    @empty
        <div class="card px-6 py-14 text-center">
            <x-icon name="clipboard" class="mx-auto h-10 w-10 text-gray-300" />
            <p class="mt-3 text-gray-500">No customer has asked for revisions yet.</p>
        </div>
    @endforelse
@endsection
