{{--
    Layout for the three logged-in areas: sidebar + top bar + the page.
    The sidebar menu changes with the user's role. More links are added as each page is built.
    A page uses it with  @extends('layouts.dashboard')
--}}
@php
    $user = auth()->user();

    // Sidebar menu for each role: [route name, text, icon]
    $menus = [
        'customer' => [
            ['customer.dashboard', 'Dashboard', 'home'],
            ['customer.orders.create', 'Place Order', 'plus'],
            ['customer.orders.index', 'My Orders', 'clipboard'],
        ],
        'admin' => [
            ['admin.dashboard', 'Dashboard', 'chart'],
            ['admin.orders.index', 'Orders', 'inbox'],
        ],
        'team_member' => [
            ['team.dashboard', 'My Tasks', 'tasks'],
        ],
    ];
    $menu = [];
    foreach ($menus[$user->role] as $item) {
        // Is this the page we are on? "My Orders" / "Orders" also stay highlighted on an order's detail page.
        $active = request()->routeIs($item[0]);
        if ($item[0] == 'customer.orders.index' && request()->routeIs('customer.orders.show')) {
            $active = true;
        }
        if ($item[0] == 'admin.orders.index' && request()->routeIs('admin.orders.show')) {
            $active = true;
        }
        $item[3] = $active; // [route name, text, icon, active?]
        $menu[] = $item;
    }

    // Number of columns of the bottom menu on a phone (written out in full so Tailwind finds the class names)
    $bottomColumns = ['', 'grid-cols-1', 'grid-cols-2', 'grid-cols-3', 'grid-cols-4'];

    $roleNames = ['customer' => 'Customer', 'admin' => 'Admin', 'team_member' => 'Team Member'];

    // Two letters for the round avatar, e.g. "Sample Customer" -> "SC"
    $words = explode(' ', $user->name);
    $initials = strtoupper(substr($words[0], 0, 1) . (isset($words[1]) ? substr($words[1], 0, 1) : ''));
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <x-head />
</head>
<body class="flex min-h-screen bg-slate-50 font-sans text-gray-700 antialiased">

    {{-- 1. Sidebar: always visible on a computer (md:flex); on a phone the menu button shows it --}}
    <aside id="menu-links" class="fixed inset-y-0 left-0 z-40 hidden w-64 flex-col border-r border-gray-200 bg-white shadow-2xl md:sticky md:shadow-none md:top-0 md:flex md:h-screen">
        <div class="flex h-16 items-center justify-between border-b border-gray-100 px-5">
            <x-logo />
            <button type="button" data-menu-toggle class="rounded-lg p-1.5 text-gray-500 hover:bg-gray-100 md:hidden" aria-label="Close menu">
                <x-icon name="x" />
            </button>
        </div>

        <nav class="flex-1 space-y-1 p-4">
            <p class="px-3 pb-2 text-xs font-semibold uppercase tracking-wider text-gray-400">Menu</p>
            @foreach ($menu as $item)
                @if ($item[3])
                    <a href="{{ route($item[0]) }}" class="flex items-center gap-3 rounded-lg bg-brand-50 px-3 py-2.5 text-sm font-semibold text-brand-700">
                        <x-icon :name="$item[2]" class="h-5 w-5 text-brand-600" /> {{ $item[1] }}
                    </a>
                @else
                    <a href="{{ route($item[0]) }}" class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium text-gray-600 hover:bg-gray-50 hover:text-gray-900">
                        <x-icon :name="$item[2]" class="h-5 w-5 text-gray-400" /> {{ $item[1] }}
                    </a>
                @endif
            @endforeach
        </nav>

        <div class="border-t border-gray-100 p-4">
            <a href="{{ route('home') }}" class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium text-gray-600 hover:bg-gray-50 hover:text-gray-900">
                <x-icon name="globe" class="h-5 w-5 text-gray-400" /> View website
            </a>
        </div>
    </aside>

    {{-- min-w-0 lets this column shrink on a phone, so a wide table scrolls inside its box --}}
    <div class="flex min-w-0 flex-1 flex-col">

        {{-- 2. Top bar: menu button (phone), name + role, Logout --}}
        <header class="sticky top-0 z-30 flex h-16 items-center justify-between gap-3 border-b border-gray-200 bg-white/85 px-4 backdrop-blur sm:px-6">
            {{-- Phone: menu button + logo. Computer: the sidebar already shows them. --}}
            <div class="flex items-center gap-2 md:hidden">
                <button id="menu-button" type="button" class="-ml-2 rounded-lg p-2 text-gray-600 hover:bg-gray-100" aria-label="Open menu">
                    <x-icon name="menu" class="h-6 w-6" />
                </button>
                <a href="{{ route('home') }}" class="flex h-8 w-8 items-center justify-center rounded-lg bg-gradient-to-br from-brand-500 to-violet-600 text-sm font-extrabold text-white">
                    {{ substr(config('company.name'), 0, 1) }}
                </a>
            </div>
            <div class="hidden md:block"></div>

            <div class="flex items-center gap-3">
                <div class="flex items-center gap-3">
                    <span class="flex h-9 w-9 items-center justify-center rounded-full bg-brand-100 text-sm font-bold text-brand-700">{{ $initials }}</span>
                    <div class="hidden leading-tight sm:block">
                        <p class="text-sm font-semibold text-gray-900">{{ $user->name }}</p>
                        <p class="text-xs text-gray-500">{{ $roleNames[$user->role] }}</p>
                    </div>
                </div>
                {{-- Logout is a POST form (with @csrf), so another website cannot log the user out with a simple link --}}
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn btn-outline px-3 py-2" title="Logout">
                        <x-icon name="logout" class="h-4 w-4" /> <span class="hidden sm:inline">Logout</span>
                    </button>
                </form>
            </div>
        </header>

        {{-- 3. The page --}}
        {{-- pb-28 on a phone: space so the bottom menu does not cover the end of the page --}}
        <main class="flex-1 px-4 pb-28 pt-6 sm:px-6 md:pb-8 md:pt-8 lg:px-8">
            <div class="mx-auto max-w-6xl">
                {{-- One-time messages from the controller: redirect(...)->with('success', '...') or ->with('error', '...') --}}
                @if (session('success'))
                    <div class="mb-6 flex items-start gap-3 rounded-xl border border-green-200 bg-green-50 p-4 text-sm text-green-800">
                        <x-icon name="check-circle" class="h-5 w-5 text-green-600" />
                        <p>{{ session('success') }}</p>
                    </div>
                @endif
                @if (session('error'))
                    <div class="mb-6 flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800">
                        <x-icon name="x-circle" class="h-5 w-5 text-red-600" />
                        <p>{{ session('error') }}</p>
                    </div>
                @endif

                @yield('content')
            </div>
        </main>
    </div>

    {{-- 4. Bottom menu: only on a phone (md:hidden), like the tab bar of a mobile app.
         The same links as the sidebar, so they are always one tap away. --}}
    <nav class="fixed inset-x-0 bottom-0 z-30 border-t border-gray-200 bg-white/95 pb-[env(safe-area-inset-bottom)] backdrop-blur md:hidden">
        <div class="grid {{ $bottomColumns[count($menu)] }}">
            @foreach ($menu as $item)
                <a href="{{ route($item[0]) }}"
                   class="flex flex-col items-center gap-1 py-2.5 text-xs {{ $item[3] ? 'font-semibold text-brand-700' : 'font-medium text-gray-500' }}">
                    <span class="flex h-8 w-12 items-center justify-center rounded-full {{ $item[3] ? 'bg-brand-50' : '' }}">
                        <x-icon :name="$item[2]" class="h-5 w-5" />
                    </span>
                    {{ $item[1] }}
                </a>
            @endforeach
        </div>
    </nav>

</body>
</html>
