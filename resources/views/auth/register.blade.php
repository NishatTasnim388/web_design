{{-- Register page: GET /register. The rules are in app/Http/Requests/Auth/RegisterRequest.php --}}
@extends('layouts.auth')

@section('title', 'Register')

@section('content')
    <h1 class="text-3xl font-bold tracking-tight text-gray-900">Create your account</h1>
    <p class="mb-8 mt-2 text-gray-500">It is free. You only pay after you accept our offer.</p>

    <form method="POST" action="{{ url('/register') }}" novalidate>
        @csrf

        <x-form-input label="Full name" name="name" autocomplete="name" placeholder="Your name" />
        <div class="grid gap-x-4 sm:grid-cols-2">
            <x-form-input label="Email" name="email" type="email" autocomplete="email" placeholder="you@example.com" />
            <x-form-input label="Phone" name="phone" autocomplete="tel" placeholder="01712345678" />
        </div>
        <div class="grid gap-x-4 sm:grid-cols-2">
            <x-form-input label="Password" name="password" type="password" autocomplete="new-password" placeholder="At least 8 characters" />
            {{-- Laravel's "confirmed" rule compares "password" with "password_confirmation" --}}
            <x-form-input label="Confirm password" name="password_confirmation" type="password" autocomplete="new-password" placeholder="Type it again" />
        </div>

        <button type="submit" class="btn btn-primary btn-lg mt-1 w-full">
            Create account <x-icon name="arrow-right" class="h-4 w-4" />
        </button>
    </form>

    <p class="mt-8 text-center text-sm text-gray-500">
        Already have an account? <a href="{{ route('login') }}" class="font-semibold text-brand-600 hover:text-brand-700">Log in</a>
    </p>
    <p class="mt-3 text-center text-sm">
        <a href="{{ route('home') }}" class="inline-flex items-center gap-1 text-gray-400 hover:text-gray-600">
            <x-icon name="arrow-left" class="h-4 w-4" /> Back to home
        </a>
    </p>
@endsection
