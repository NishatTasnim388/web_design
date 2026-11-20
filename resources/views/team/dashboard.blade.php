{{-- Team member's page: GET /team. The real task list comes in the Task feature (plan Week 6). --}}
@extends('layouts.dashboard')

@section('title', 'My Tasks')

@section('content')
    <div class="mb-8">
        <h1 class="page-title">My Tasks</h1>
        <p class="page-subtitle">Hello {{ auth()->user()->name }}, the tasks the admin gives you will appear here.</p>
    </div>

    <div class="card px-6 py-16 text-center">
        <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-brand-50 text-brand-600">
            <x-icon name="tasks" class="h-7 w-7" />
        </span>
        <h2 class="mt-5 text-lg font-semibold text-gray-900">No tasks yet</h2>
        <p class="mx-auto mt-2 max-w-sm text-gray-500">When the admin assigns you a task, you will see its deadline here and can submit your work.</p>
    </div>
@endsection
