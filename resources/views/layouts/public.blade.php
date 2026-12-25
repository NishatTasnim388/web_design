{{--
    Layout for the public website: top menu, the page, and the footer.
    A page uses it like this:

        @extends('layouts.public')
        @section('title', 'Services')
        @section('content')
            ...the page...
        @endsection
--}}
@php
    // route name => text on the menu
    $links = [
        'home' => 'Home',
        'services' => 'Services',
        'portfolio' => 'Portfolio',
        'about' => 'About',
        'contact' => 'Contact',
    ];
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <x-head />
</head>
<body class="flex min-h-screen flex-col bg-canvas font-sans text-gray-700 antialiased">

    {{-- 1. Top menu. "sticky top-0" keeps it at the top while scrolling. --}}
    <header class="sticky top-0 z-30 border-b border-line bg-white/85 backdrop-blur">
        <nav class="relative mx-auto flex h-16 max-w-7xl items-center justify-between px-4">
            <x-logo />

            {{-- "Menu" button: only on small screens (lg:hidden). app.js shows or hides the links. --}}
            <button id="menu-button" type="button" class="rounded-lg p-2 text-gray-700 hover:bg-gray-100 lg:hidden" aria-label="Open menu">
                <x-icon name="menu" class="h-6 w-6" />
            </button>

            <div id="menu-links" class="absolute left-0 top-16 hidden w-full flex-col border-b lg:flex-row border-line bg-white p-4 shadow-lg lg:static lg:flex lg:w-auto lg:items-center lg:gap-1 lg:border-0 lg:bg-transparent lg:p-0 lg:shadow-none">
                @foreach ($links as $routeName => $label)
                    {{-- request()->routeIs(...) is true on the page we are on, so that link is highlighted --}}
                    @if (request()->routeIs($routeName))
                        <a href="{{ route($routeName) }}" class="block rounded-lg bg-brand-50 px-3.5 py-2 text-sm font-semibold text-brand-700">{{ $label }}</a>
                    @else
                        <a href="{{ route($routeName) }}" class="block rounded-lg px-3.5 py-2 text-sm font-medium text-gray-600 hover:bg-gray-100 hover:text-gray-900">{{ $label }}</a>
                    @endif
                @endforeach

                <div class="mt-3 flex flex-col gap-2 border-t border-line pt-3 lg:ml-3 lg:mt-0 lg:flex-row lg:items-center lg:border-0 lg:pt-0">
                    {{-- @auth = someone is logged in; @guest = a visitor --}}
                    @auth
                        <a href="{{ url(auth()->user()->homePath()) }}" class="btn btn-primary">
                            <x-icon name="user" class="h-4 w-4" /> My Account
                        </a>
                    @endauth
                    @guest
                        <a href="{{ route('login') }}" class="btn btn-outline">Login</a>
                        <a href="{{ route('register') }}" class="btn btn-primary">Get started</a>
                    @endguest
                </div>
            </div>
        </nav>
    </header>

    {{-- 2. The page itself: whatever the page puts in @section('content') --}}
    <main class="flex-1">
        @yield('content')
    </main>

    {{-- 3. Footer --}}
    <footer class="bg-ink text-sm text-gray-400">
        <div class="mx-auto grid max-w-7xl grid-cols-2 gap-x-6 gap-y-10 px-4 py-10 sm:py-14 lg:grid-cols-4">
            <div class="col-span-2">
                <x-logo dark />
                <p class="mt-4 max-w-sm leading-relaxed">{{ config('company.tagline') }} From the first idea to the final delivery, every step is tracked in one place.</p>
            </div>

            <div>
                <h3 class="mb-4 text-xs font-semibold uppercase tracking-wider text-gray-200">Pages</h3>
                <ul class="space-y-2.5">
                    @foreach ($links as $routeName => $label)
                        <li><a href="{{ route($routeName) }}" class="hover:text-white">{{ $label }}</a></li>
                    @endforeach
                </ul>
            </div>

            {{-- Smallest phones: the whole width (the email is long). From 400px up: beside "Pages". --}}
            <div class="col-span-2 min-[400px]:col-span-1">
                <h3 class="mb-4 text-xs font-semibold uppercase tracking-wider text-gray-200">Contact</h3>
                <ul class="space-y-2.5">
                    <li class="flex items-center gap-2"><x-icon name="phone" class="h-4 w-4" /> {{ config('company.phone') }}</li>
                    <li class="flex items-center gap-2"><x-icon name="mail" class="h-4 w-4" /> {{ config('company.email') }}</li>
                    <li class="flex items-start gap-2"><x-icon name="map-pin" class="mt-0.5 h-4 w-4" /> {{ config('company.address') }}</li>
                </ul>
            </div>
        </div>

        <div class="border-t border-white/10">
            <div class="mx-auto flex max-w-7xl flex-col gap-2 px-4 py-5 text-xs md:flex-row md:justify-between">
                <p>© {{ date('Y') }} {{ config('company.name') }}. All rights reserved.</p>
                <a href="{{ route('admin.login') }}" class="hover:text-white">Admin Login</a>
            </div>
        </div>
    </footer>

    {{-- WhatsApp chat button, at the bottom right of every public page --}}
    <a href="https://wa.me/{{ config('company.whatsapp') }}" target="_blank" rel="noopener noreferrer" aria-label="Chat with us on WhatsApp"
       class="group fixed bottom-5 right-5 z-40 flex items-center gap-2 rounded-full bg-[#25D366] p-3.5 text-white shadow-lg shadow-black/20 transition hover:-translate-y-0.5 hover:bg-[#1ebe5b] sm:px-5">
        <x-whatsapp-icon class="h-6 w-6" />
        <span class="hidden text-sm font-semibold sm:inline">Chat with us</span>
    </a>

</body>
</html>
