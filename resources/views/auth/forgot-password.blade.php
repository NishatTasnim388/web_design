{{-- "Forgot password" page: PasswordResetController@showForgot --}}
@extends('layouts.auth')

@section('title', 'Forgot password')

@section('content')
    <h1 class="text-3xl font-bold tracking-tight text-gray-900">Forgot your password?</h1>
    <p class="mb-8 mt-2 text-gray-500">Write your email. We send you a link to choose a new password.</p>

    @if (session('success'))
        <div class="mb-6 rounded-xl border border-green-200 bg-green-50 p-4 text-sm text-green-800">{{ session('success') }}</div>
    @endif

    <form method="POST" action="{{ route('password.email') }}" novalidate>
        @csrf
        <x-form-input label="Email" name="email" type="email" autocomplete="email" placeholder="you@example.com" />
        <button type="submit" class="btn btn-primary btn-lg mt-1 w-full">Send the link</button>
    </form>

    <p class="mt-8 text-center text-sm text-gray-500">
        <a href="{{ route('login') }}" class="font-semibold text-brand-600 hover:text-brand-700">Back to Login</a>
    </p>
@endsection
