{{--
    One page for two logins (AuthController gives $adminOnly):
      /login        $adminOnly = false   everyone (customer, admin, team member)
      /admin/login  $adminOnly = true    only the admin
--}}
@extends('layouts.auth')

@section('title', $adminOnly ? 'Admin Login' : 'Login')

@section('content')
    <h1 class="mb-1 text-2xl font-bold text-gray-800">{{ $adminOnly ? 'Admin Login' : 'Login' }}</h1>
    <p class="mb-6 text-sm text-gray-500">
        {{ $adminOnly ? 'For the company admin only.' : 'For customers and team members.' }}
    </p>

    {{-- The form is sent to the same address it came from: /login or /admin/login --}}
    <form method="POST" action="{{ $adminOnly ? url('/admin/login') : url('/login') }}" novalidate>
        {{-- @csrf adds a hidden secret key; Laravel refuses a form without it (stops fake forms from other sites) --}}
        @csrf

        <x-form-input label="Email" name="email" type="email" autocomplete="email" />
        <x-form-input label="Password" name="password" type="password" autocomplete="current-password" />

        <button type="submit" class="w-full rounded-md bg-blue-600 py-2 font-semibold text-white hover:bg-blue-700">
            Login
        </button>
    </form>

    {{-- The admin account is made by the company, so the Admin Login page has no Register link. --}}
    @if ($adminOnly)
        <p class="mt-4 text-center text-sm text-gray-600">
            Not the admin? <a href="{{ route('login') }}" class="text-blue-600 hover:underline">Go to the normal Login</a>
        </p>
    @else
        <p class="mt-4 text-center text-sm text-gray-600">
            No account? <a href="{{ route('register') }}" class="text-blue-600 hover:underline">Register</a>
        </p>
    @endif

    <p class="mt-2 text-center text-sm">
        <a href="{{ route('home') }}" class="text-gray-500 hover:underline">← Back to home</a>
    </p>
@endsection
