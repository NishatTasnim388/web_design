{{--
    Team page for the admin: GET /admin/team  (plan Day 26-27)
    TeamController@index gives $members (each with open_tasks_count).
    Left: all team members with Deactivate / Activate. Right: the "Add team member" form.
--}}
@extends('layouts.dashboard')

@section('title', 'Team')

@section('content')
    <div class="mb-8">
        <h1 class="page-title flex items-center gap-3"><x-page-icon name="user" color="emerald" /> <span class="min-w-0">Team</span></h1>
        <p class="page-subtitle">Add team members and decide who can log in. Only the admin can create these accounts.</p>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">

        {{-- 1. Team members --}}
        <div class="min-w-0 lg:col-span-2">
            @if ($members->isEmpty())
                <div class="card px-6 py-16 text-center">
                    <x-icon name="user" class="mx-auto h-10 w-10 text-gray-300" />
                    <p class="mt-3 text-gray-500">No team members yet. Add the first one with the form.</p>
                </div>
            @else
                <ul class="space-y-3">
                    @foreach ($members as $member)
                        @php
                            $active = $member->isActive();
                            $words = explode(' ', $member->name);
                            $initials = strtoupper(substr($words[0], 0, 1) . (isset($words[1]) ? substr($words[1], 0, 1) : ''));
                        @endphp
                        <li class="card flex flex-wrap items-center gap-4 p-4 sm:p-5 {{ $active ? '' : 'opacity-70' }}">
                            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full font-bold {{ $active ? 'bg-brand-100 text-brand-700' : 'bg-gray-200 text-gray-500' }}">{{ $initials }}</span>

                            <div class="min-w-0 flex-1">
                                <p class="flex flex-wrap items-center gap-2 font-semibold text-gray-900">
                                    <a href="{{ route('admin.team.show', $member) }}" class="hover:text-brand-700 hover:underline">{{ $member->name }}</a>
                                    @if ($active)
                                        <span class="rounded-full bg-green-50 px-2 py-0.5 text-xs font-semibold text-green-700">Active</span>
                                    @else
                                        <span class="rounded-full bg-gray-100 px-2 py-0.5 text-xs font-semibold text-gray-600">Deactivated</span>
                                    @endif
                                </p>
                                <p class="truncate text-sm text-gray-500">{{ $member->skill ?: 'Team member' }} · {{ $member->email }} · {{ $member->phone }}</p>
                                <p class="mt-1 text-xs text-gray-400">{{ $member->open_tasks_count }} open {{ $member->open_tasks_count == 1 ? 'task' : 'tasks' }}</p>
                            </div>

                            <a href="{{ route('admin.team.show', $member) }}" class="btn btn-outline px-3 py-2 text-xs">View / Edit</a>

                            @if ($active)
                                {{-- confirm(): the browser asks "are you sure?" before sending.
                                     @js() turns the text into a safe JavaScript string, even if the name has a ' in it. --}}
                                <form method="POST" action="{{ route('admin.team.deactivate', $member) }}"
                                      onsubmit="return confirm(@js('Deactivate ' . $member->name . '? They will not be able to log in.'))">
                                    @csrf
                                    <button type="submit" class="btn btn-outline px-3 py-2 text-xs">Deactivate</button>
                                </form>
                            @else
                                <form method="POST" action="{{ route('admin.team.activate', $member) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-primary px-3 py-2 text-xs">Activate</button>
                                </form>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        {{-- 2. Add team member --}}
        <div class="card h-fit border-t-4 border-t-emerald-500 p-6">
            <h2 class="font-semibold text-gray-900">Add team member</h2>
            <p class="mb-5 mt-1 text-sm text-gray-500">They log in on the normal Login page with this email and password. Use "Generate" or type one, copy it and tell it to them. It is saved hidden (hashed), so it cannot be shown again later: to change it, set a new one on the member page.</p>

            <form method="POST" action="{{ route('admin.team.store') }}" novalidate>
                @csrf
                <x-form-input label="Full name" name="name" placeholder="e.g. Arif Hossain" />
                <x-form-input label="Email" name="email" type="email" placeholder="name@webdesignco.com.bd" />
                <x-form-input label="Phone" name="phone" placeholder="01712345678" />
                <x-form-input label="Skill (optional)" name="skill" placeholder="e.g. Frontend Developer" />
                <x-form-input label="First password" name="password" type="password" generate autocomplete="new-password" placeholder="At least 8 characters" />

                <button type="submit" class="btn btn-primary w-full"><x-icon name="plus" class="h-4 w-4" /> Add team member</button>
            </form>
        </div>

    </div>
@endsection
