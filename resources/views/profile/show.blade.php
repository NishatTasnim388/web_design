{{--
    My profile: GET /profile (ProfileController@show gives $user)
    Two forms: name + phone, and a new password (the old password is needed).
--}}
@extends('layouts.dashboard')

@section('title', 'My profile')

@section('content')
    <div class="mb-6">
        <h1 class="page-title flex items-center gap-3"><x-page-icon name="user" color="sky" /> <span class="min-w-0">My profile</span></h1>
        <p class="page-subtitle">Your details and your password.</p>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <div class="card p-6">
            <h2 class="font-semibold text-gray-900">Your details</h2>
            <form method="POST" action="{{ route('profile.update') }}" class="mt-5" novalidate>
                @csrf
                <x-form-input label="Name" name="name" :value="$user->name" autocomplete="name" />
                <div class="mb-5">
                    <label class="form-label">Email</label>
                    <p class="form-field border-gray-200 bg-gray-50 text-gray-500">{{ $user->email }}</p>
                    <p class="mt-1 text-xs text-gray-500">The email cannot be changed here. Ask the admin if it is wrong.</p>
                </div>
                <x-form-input label="Mobile number" name="phone" :value="$user->phone" placeholder="01712345678" autocomplete="tel" />
                <button type="submit" class="btn btn-primary">Save</button>
            </form>
        </div>

        <div class="card p-6">
            <h2 class="font-semibold text-gray-900">Change the password</h2>
            <form method="POST" action="{{ route('profile.password') }}" class="mt-5" novalidate>
                @csrf
                <x-form-input label="Current password" name="current_password" type="password" autocomplete="current-password" />
                <x-form-input label="New password" name="password" type="password" autocomplete="new-password" />
                <x-form-input label="Repeat the new password" name="password_confirmation" type="password" autocomplete="new-password" />
                <button type="submit" class="btn btn-primary">Change the password</button>
            </form>
        </div>
    </div>
@endsection
