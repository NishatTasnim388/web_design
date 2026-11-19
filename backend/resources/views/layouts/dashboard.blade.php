{{--
    Layout for the three logged-in areas: sidebar + top bar + the page.
    The sidebar menu changes with the user's role. More links are added as each page is built.
    A page uses it with  @extends('layouts.dashboard')
--}}
@php
    $user = auth()->user();

    // Sidebar menu for each role: [route name, text]
    $menus = [
        'customer' => [
            ['customer.dashboard', 'Dashboard'],
            ['customer.orders.create', 'Place Order'],
            ['customer.orders.index', 'My Orders'],
        ],
        'admin' => [
            ['admin.dashboard', 'Dashboard'],
            ['admin.orders.index', 'Orders'],
        ],
        'team_member' => [
            ['team.dashboard', 'My Tasks'],
        ],
    ];
    $menu = $menus[$user->role];

    $roleNames = ['customer' => 'Customer', 'admin' => 'Admin', 'team_member' => 'Team Member'];
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title') | {{ config('company.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen bg-gray-100 text-gray-800">

    {{-- 1. Sidebar: always visible on a computer (md:block); on a phone the "Menu" button shows it --}}
    <aside id="menu-links" class="fixed inset-y-0 left-0 z-20 hidden w-60 bg-gray-800 p-4 md:static md:block">
        <a href="{{ route('home') }}" class="mb-6 block text-lg font-bold text-white">{{ config('company.name') }}</a>
        <nav class="space-y-1">
            @foreach ($menu as $item)
                {{-- "My Orders" / "Orders" also stay blue on an order's detail page --}}
                @php
                    $active = request()->routeIs($item[0]);
                    if ($item[0] == 'customer.orders.index' && request()->routeIs('customer.orders.show')) {
                        $active = true;
                    }
                    if ($item[0] == 'admin.orders.index' && request()->routeIs('admin.orders.show')) {
                        $active = true;
                    }
                @endphp
                @if ($active)
                    <a href="{{ route($item[0]) }}" class="block rounded-md bg-blue-600 px-4 py-2 text-white">{{ $item[1] }}</a>
                @else
                    <a href="{{ route($item[0]) }}" class="block rounded-md px-4 py-2 text-gray-300 hover:bg-gray-700">{{ $item[1] }}</a>
                @endif
            @endforeach
        </nav>
    </aside>

    {{-- min-w-0 lets this column shrink on a phone, so a wide table scrolls inside its box --}}
    <div class="flex min-w-0 flex-1 flex-col">

        {{-- 2. Top bar: Menu button (phone), name + role, Logout --}}
        <header class="flex items-center justify-between gap-2 bg-white px-4 py-3 shadow-sm">
            <button id="menu-button" type="button" class="rounded-md border px-3 py-1 md:hidden">Menu</button>
            <p class="text-sm text-gray-600">
                {{ $user->name }}
                <span class="rounded bg-gray-200 px-2 py-0.5 text-xs">{{ $roleNames[$user->role] }}</span>
            </p>
            {{-- Logout is a POST form (with @csrf), so another website cannot log the user out with a simple link --}}
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="rounded-md bg-gray-800 px-4 py-1.5 text-sm text-white hover:bg-gray-900">Logout</button>
            </form>
        </header>

        {{-- 3. The page --}}
        <main class="flex-1 p-6">
            {{-- One-time messages from the controller: redirect(...)->with('success', '...') or ->with('error', '...') --}}
            @if (session('success'))
                <p class="mb-4 rounded-md bg-green-50 p-3 text-sm text-green-800">{{ session('success') }}</p>
            @endif
            @if (session('error'))
                <p class="mb-4 rounded-md bg-red-50 p-3 text-sm text-red-700">{{ session('error') }}</p>
            @endif

            @yield('content')
        </main>
    </div>

</body>
</html>
