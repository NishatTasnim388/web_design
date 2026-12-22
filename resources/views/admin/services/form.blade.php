{{-- Add or edit a service. $service is a new (empty) Service for "add", or the saved one for "edit". --}}
@extends('layouts.dashboard')

@section('title', $service->exists ? 'Edit service' : 'Add a service')

@section('content')
    <div class="mb-6">
        <h1 class="page-title flex items-center gap-3"><x-page-icon name="briefcase" color="brand" /> <span class="min-w-0">{{ $service->exists ? 'Edit the service' : 'Add a service' }}</span></h1>
    </div>

    <div class="card max-w-2xl p-6">
        <form method="POST" action="{{ $service->exists ? route('admin.services.update', $service) : route('admin.services.store') }}" novalidate>
            @csrf
            @if ($service->exists)
                @method('PUT')
            @endif

            <x-form-input label="Name" name="name" :value="$service->name" />
            <x-form-textarea label="Description" name="description" rows="4" :value="$service->description" />

            <p class="mb-3 mt-2 text-sm font-semibold text-gray-900">Our own live website (optional)</p>
            <x-form-input label="Website link" name="demo_url" :value="$service->demo_url" placeholder="https://example.com" />
            <div class="grid gap-x-4 sm:grid-cols-2">
                <x-form-input label="Website name" name="demo_name" :value="$service->demo_name" />
                <x-form-input label="Category" name="demo_category" :value="$service->demo_category" placeholder="e.g. Online shops" />
            </div>

            <x-form-textarea label="Task list (used by Suggest tasks)" name="task_template" rows="7" hint="One task on each line: Title | What to do. Leave it empty for the standard list."
                             :value="app(\App\Services\TaskSuggestionService::class)->templateText($service)" />

            <label class="mb-6 flex items-center gap-2 text-sm text-gray-700">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $service->is_active)) class="h-4 w-4 rounded border-gray-300">
                Show this service on the website and in the order form
            </label>

            <div class="flex gap-3">
                <button type="submit" class="btn btn-primary">Save</button>
                <a href="{{ route('admin.services.index') }}" class="btn btn-outline">Cancel</a>
            </div>
        </form>
    </div>
@endsection
