{{--
    Layout for the public website: top menu, the page, and the footer.
    A page uses it like this:

        @extends('layouts.public')
        @section('title', 'Services')
        @section('content')
            ...the page...
        @endsection
--}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title') | {{ config('company.name') }}</title>

    {{-- Loads Tailwind CSS and our small JavaScript (built by Vite) --}}
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen flex-col bg-gray-50 text-gray-800">

    {{-- 1. Top menu --}}
    <header class="bg-white shadow-sm">
        <nav class="relative mx-auto flex max-w-6xl items-center justify-between px-4 py-3">
            <a href="{{ route('home') }}" class="text-xl font-bold text-blue-600">{{ config('company.name') }}</a>

            {{-- "Menu" button: only on small screens (md:hidden). app.js shows or hides the links. --}}
            <button id="menu-button" type="button" class="rounded-md border px-3 py-1 md:hidden">Menu</button>

            <div id="menu-links" class="absolute left-0 top-14 z-10 hidden w-full bg-white p-4 shadow md:static md:flex md:w-auto md:items-center md:gap-2 md:p-0 md:shadow-none">
                @php
                    // route name => text on the menu
                    $links = [
                        'home' => 'Home',
                        'services' => 'Services',
                        'portfolio' => 'Portfolio',
                        'contact' => 'Contact',
                    ];
                @endphp

                @foreach ($links as $routeName => $label)
                    {{-- request()->routeIs(...) is true on the page we are on, so that link is blue and bold --}}
                    @if (request()->routeIs($routeName))
                        <a href="{{ route($routeName) }}" class="block rounded-md px-3 py-2 font-semibold text-blue-600">{{ $label }}</a>
                    @else
                        <a href="{{ route($routeName) }}" class="block rounded-md px-3 py-2 text-gray-700 hover:text-blue-600">{{ $label }}</a>
                    @endif
                @endforeach

                {{-- @auth = someone is logged in; @guest = a visitor --}}
                @auth
                    <a href="{{ url(auth()->user()->homePath()) }}" class="mt-2 block rounded-md bg-blue-600 px-4 py-2 text-center text-white md:mt-0">My Account</a>
                @endauth
                @guest
                    <a href="{{ route('login') }}" class="block rounded-md px-3 py-2 text-gray-700 hover:text-blue-600">Login</a>
                    <a href="{{ route('register') }}" class="mt-2 block rounded-md bg-blue-600 px-4 py-2 text-center text-white md:mt-0">Register</a>
                @endguest
            </div>
        </nav>
    </header>

    {{-- 2. The page itself: whatever the page puts in @section('content') --}}
    <main class="flex-1">
        @yield('content')
    </main>

    {{-- 3. Footer --}}
    <footer class="bg-gray-800 py-8 text-sm text-gray-300">
        <div class="mx-auto flex max-w-6xl flex-col gap-2 px-4 md:flex-row md:justify-between">
            <p>© {{ date('Y') }} {{ config('company.name') }}. All rights reserved.</p>
            <p>
                {{ config('company.phone') }} · {{ config('company.email') }}
                · <a href="{{ route('admin.login') }}" class="text-gray-400 hover:text-white hover:underline">Admin Login</a>
            </p>
        </div>
    </footer>

</body>
</html>
