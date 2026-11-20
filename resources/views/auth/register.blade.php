{{-- Register page: GET /register. The rules are in app/Http/Requests/Auth/RegisterRequest.php --}}
@extends('layouts.auth')

@section('title', 'Register')

@section('content')
    <h1 class="mb-6 text-2xl font-bold text-gray-800">Create an account</h1>

    <form method="POST" action="{{ url('/register') }}" novalidate>
        @csrf

        <x-form-input label="Full name" name="name" />
        <x-form-input label="Email" name="email" type="email" />
        <x-form-input label="Phone" name="phone" placeholder="01712345678" />
        <x-form-input label="Password" name="password" type="password" autocomplete="new-password" />
        {{-- Laravel's "confirmed" rule compares "password" with "password_confirmation" --}}
        <x-form-input label="Confirm password" name="password_confirmation" type="password" autocomplete="new-password" />

        <button type="submit" class="w-full rounded-md bg-blue-600 py-2 font-semibold text-white hover:bg-blue-700">
            Register
        </button>
    </form>

    <p class="mt-4 text-center text-sm text-gray-600">
        Already have an account? <a href="{{ route('login') }}" class="text-blue-600 hover:underline">Login</a>
    </p>
    <p class="mt-2 text-center text-sm">
        <a href="{{ route('home') }}" class="text-gray-500 hover:underline">← Back to home</a>
    </p>
@endsection
