{{--
    One page for two logins (AuthController gives $adminOnly):
      /login        $adminOnly = false   everyone (customer, admin, team member)
      /admin/login  $adminOnly = true    only the admin
--}}
@extends('layouts.auth')

@section('title', $adminOnly ? 'Admin Login' : 'Login')

@section('content')
    @if ($adminOnly)
        <span class="mb-4 inline-flex items-center gap-1.5 rounded-full bg-gray-900 px-3 py-1 text-xs font-semibold text-white">
            <x-icon name="shield" class="h-3.5 w-3.5" /> Admin area
        </span>
    @endif

    <h1 class="text-3xl font-bold tracking-tight text-gray-900">{{ $adminOnly ? 'Admin Login' : 'Welcome back' }}</h1>
    <p class="mb-8 mt-2 text-gray-500">
        {{ $adminOnly ? 'For the company admin only.' : 'Log in to follow your orders. For customers and team members.' }}
    </p>

    {{-- The form is sent to the same address it came from: /login or /admin/login --}}
    @if (session('success'))
        <div class="mb-6 rounded-xl border border-green-200 bg-green-50 p-4 text-sm text-green-800">{{ session('success') }}</div>
    @endif

    <form method="POST" action="{{ $adminOnly ? url('/admin/login') : url('/login') }}" novalidate>
        {{-- @csrf adds a hidden secret key; Laravel refuses a form without it (stops fake forms from other sites) --}}
        @csrf

        <x-form-input label="Email" name="email" type="email" autocomplete="email" placeholder="you@example.com" />
        <x-form-input label="Password" name="password" type="password" autocomplete="current-password" placeholder="••••••••" />
        <p class="-mt-3 mb-5 text-right text-sm"><a href="{{ route('password.request') }}" class="text-brand-600 hover:text-brand-700">Forgot your password?</a></p>

        <button type="submit" class="btn btn-primary btn-lg mt-1 w-full">
            Log in <x-icon name="arrow-right" class="h-4 w-4" />
        </button>
    </form>

    {{-- The admin account is made by the company, so the Admin Login page has no Register link. --}}
    @if ($adminOnly)
        <p class="mt-8 text-center text-sm text-gray-500">
            Not the admin? <a href="{{ route('login') }}" class="font-semibold text-brand-600 hover:text-brand-700">Go to the normal Login</a>
        </p>
    @else
        <p class="mt-8 text-center text-sm text-gray-500">
            No account yet? <a href="{{ route('register') }}" class="font-semibold text-brand-600 hover:text-brand-700">Create one for free</a>
        </p>
    @endif

    <p class="mt-3 text-center text-sm">
        <a href="{{ route('home') }}" class="inline-flex items-center gap-1 text-gray-400 hover:text-gray-600">
            <x-icon name="arrow-left" class="h-4 w-4" /> Back to home
        </a>
    </p>
@endsection
