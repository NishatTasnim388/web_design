{{-- Choose a new password: PasswordResetController@showReset (the link in the email) --}}
@extends('layouts.auth')

@section('title', 'New password')

@section('content')
    <h1 class="text-3xl font-bold tracking-tight text-gray-900">Choose a new password</h1>
    <p class="mb-8 mt-2 text-gray-500">At least 8 characters, with letters and numbers.</p>

    <form method="POST" action="{{ route('password.update') }}" novalidate>
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <x-form-input label="Email" name="email" type="email" :value="$email" autocomplete="email" />
        <x-form-input label="New password" name="password" type="password" autocomplete="new-password" />
        <x-form-input label="Repeat the new password" name="password_confirmation" type="password" autocomplete="new-password" />
        <button type="submit" class="btn btn-primary btn-lg mt-1 w-full">Save the password</button>
    </form>
@endsection
