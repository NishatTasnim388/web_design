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
            ['customer.projects.index', 'My Projects', 'briefcase'],
            ['customer.work.index', 'Work to check', 'globe'],
        ],
        'admin' => [
            ['admin.dashboard', 'Dashboard', 'chart'],
            ['admin.orders.index', 'Orders', 'inbox'],
            ['admin.projects.index', 'Projects', 'briefcase'],
            ['admin.tasks.index', 'Tasks', 'tasks'],
            ['admin.revisions.index', 'Customer feedback', 'clipboard'],
            ['admin.messages.index', 'Messages', 'mail'],
            ['admin.portfolio.index', 'Portfolio', 'trophy'],
            ['admin.reports', 'Reports', 'chart'],
            ['admin.team.index', 'Team', 'user'],
            ['admin.services.index', 'Services', 'briefcase'],
            ['admin.settings.edit', 'Company details', 'globe'],
        ],
        'team_member' => [
            ['team.dashboard', 'My Tasks', 'tasks'],
        ],
    ];
    // Red numbers: only what is new since the page was last opened (App\Support\MenuBadges)
    $badges = \App\Support\MenuBadges::for($user);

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
        if ($item[0] == 'admin.projects.index' && request()->routeIs('admin.projects.show', 'admin.tasks.edit')) {
            $active = true;
        }
        if ($item[0] == 'admin.services.index' && request()->routeIs('admin.services.*')) {
            $active = true;
        }
        if ($item[0] == 'team.dashboard' && request()->routeIs('team.tasks.show')) {
            $active = true;
        }
        $item[3] = $active; // [route name, text, icon, active?, red number]
        $item[4] = $badges[$item[0]] ?? 0;
        $menu[] = $item;
    }

    // Number of columns of the bottom menu on a phone (written out in full so Tailwind finds the class names)
    $bottomColumns = ['', 'grid-cols-1', 'grid-cols-2', 'grid-cols-3', 'grid-cols-4', 'grid-cols-5', 'grid-cols-6'];

    $roleNames = ['customer' => 'Customer', 'admin' => 'Admin', 'team_member' => 'Team Member'];

    // Two letters for the round avatar, e.g. "Imran Chowdhury" -> "IC"
    $words = explode(' ', $user->name);
    $initials = strtoupper(substr($words[0], 0, 1) . (isset($words[1]) ? substr($words[1], 0, 1) : ''));
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <x-head />
</head>
<body class="flex min-h-screen bg-canvas bg-[radial-gradient(56rem_24rem_at_75%_-6rem,rgba(37,99,235,0.07),transparent)] bg-no-repeat font-sans text-gray-700 antialiased">

    {{-- 1. Sidebar: always visible on a computer (md:flex); on a phone the menu button shows it --}}
    <aside id="menu-links" class="fixed inset-y-0 left-0 z-40 hidden w-64 flex-col bg-gradient-to-b from-brand-900 via-brand-800 to-brand-700 text-white shadow-2xl md:sticky md:shadow-none md:top-0 md:flex md:h-screen">
        <div class="flex h-16 items-center justify-between border-b border-white/10 px-5">
            <x-logo dark />
            <button type="button" data-menu-toggle class="rounded-lg p-1.5 text-blue-100 hover:bg-white/10 md:hidden" aria-label="Close menu">
                <x-icon name="x" />
            </button>
        </div>

        {{-- min-h-0 + overflow-y-auto: on a short laptop screen the menu scrolls inside the sidebar instead of being cut off --}}
        <nav class="min-h-0 flex-1 space-y-1 overflow-y-auto p-4 [scrollbar-color:rgba(255,255,255,0.25)_transparent] [scrollbar-width:thin] short:space-y-0.5 short:py-3">
            <p class="px-3 pb-2 text-xs font-semibold uppercase tracking-wider text-blue-200/70">Menu</p>
            @foreach ($menu as $item)
                @if ($item[3])
                    <a href="{{ route($item[0]) }}" class="flex items-center gap-3 rounded-lg bg-white px-3 py-2.5 short:py-2 text-sm font-semibold text-brand-800 shadow-sm">
                        <x-icon :name="$item[2]" class="h-5 w-5 text-brand-600" /> <span class="flex-1">{{ $item[1] }}</span>
                        @if ($item[4] > 0)<span class="rounded-full bg-red-500 px-2 py-0.5 text-xs font-bold text-white">{{ $item[4] }}</span>@endif
                    </a>
                @else
                    <a href="{{ route($item[0]) }}" class="flex items-center gap-3 rounded-lg px-3 py-2.5 short:py-2 text-sm font-medium text-blue-100 hover:bg-white/10 hover:text-white">
                        <x-icon :name="$item[2]" class="h-5 w-5 text-blue-200" /> <span class="flex-1">{{ $item[1] }}</span>
                        @if ($item[4] > 0)<span class="rounded-full bg-red-500 px-2 py-0.5 text-xs font-bold text-white">{{ $item[4] }}</span>@endif
                    </a>
                @endif
            @endforeach
        </nav>

        <div class="shrink-0 border-t border-white/10 p-4 short:p-2">
            <a href="{{ route('home') }}" class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium text-blue-100 hover:bg-white/10 hover:text-white">
                <x-icon name="globe" class="h-5 w-5 text-blue-200" /> View website
            </a>
        </div>
    </aside>

    {{-- min-w-0 lets this column shrink on a phone, so a wide table scrolls inside its box --}}
    <div class="flex min-w-0 flex-1 flex-col">

        {{-- 2. Top bar: menu button (phone), name + role, Logout --}}
        <header class="sticky top-0 z-30 flex h-16 items-center justify-between gap-3 border-b border-line bg-white/85 px-4 backdrop-blur sm:px-6">
            {{-- Phone: menu button + logo. Computer: the sidebar already shows them. --}}
            <div class="flex items-center gap-2 md:hidden">
                <button id="menu-button" type="button" class="-ml-2 rounded-lg p-2 text-gray-600 hover:bg-gray-100" aria-label="Open menu">
                    <x-icon name="menu" class="h-6 w-6" />
                </button>
                <a href="{{ route('home') }}" class="flex h-8 w-8 items-center justify-center rounded-lg bg-gradient-to-br from-brand-500 to-brand-700 text-sm font-extrabold text-white">
                    {{ substr(config('company.name'), 0, 1) }}
                </a>
            </div>
            <div class="hidden md:block"></div>

            <div class="flex items-center gap-3">
                {{-- Admin and customer: bell with the number of unread notifications --}}
                @unless ($user->isTeamMember())
                    @php $unread = \App\Models\Alert::where('user_id', $user->id)->where('is_read', false)->count(); @endphp
                    <a href="{{ route('notifications') }}" class="relative rounded-lg p-2 text-gray-600 hover:bg-gray-100" title="{{ $unread }} new notification(s)" aria-label="{{ $unread }} new notification(s)">
                        <x-icon name="bell" class="h-6 w-6" />
                        @if ($unread > 0)
                            <span class="absolute -right-0.5 -top-0.5 flex h-5 min-w-5 items-center justify-center rounded-full bg-red-600 px-1 text-[11px] font-bold text-white">{{ $unread }}</span>
                        @endif
                    </a>
                @endunless
                {{-- Team member: a bell with the number of tasks that have news --}}
                @if ($user->isTeamMember())
                    @php $newsCount = \App\Models\Task::where('assigned_to', $user->id)->where('has_news', true)->count(); @endphp
                    <a href="{{ route('team.dashboard') }}" class="relative rounded-lg p-2 text-gray-600 hover:bg-gray-100" title="{{ $newsCount }} new notification(s)" aria-label="{{ $newsCount }} new notification(s)">
                        <x-icon name="bell" class="h-6 w-6" />
                        @if ($newsCount > 0)
                            <span class="absolute -right-0.5 -top-0.5 flex h-5 min-w-5 items-center justify-center rounded-full bg-red-600 px-1 text-[11px] font-bold text-white">{{ $newsCount }}</span>
                        @endif
                    </a>
                @endif
                <a href="{{ route('profile.show') }}" title="My profile" class="flex items-center gap-3 rounded-lg hover:opacity-80">
                    <span class="flex h-9 w-9 items-center justify-center rounded-full bg-brand-100 text-sm font-bold text-brand-700">{{ $initials }}</span>
                    <div class="hidden leading-tight sm:block">
                        <p class="text-sm font-semibold text-gray-900">{{ $user->name }}</p>
                        <p class="text-xs text-gray-500">{{ $roleNames[$user->role] }}</p>
                    </div>
                </a>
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
        <main class="flex-1 px-4 pt-6 sm:px-6 md:pb-8 md:pt-8 lg:px-8 {{ count($menu) > 1 ? 'pb-28' : 'pb-8' }}">
            <div class="mx-auto max-w-7xl">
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
    {{-- With only one menu link (team member) the bar is not needed. --}}
    @if (count($menu) > 1)
    <nav class="fixed inset-x-0 bottom-0 z-30 border-t border-line bg-white/95 pb-[env(safe-area-inset-bottom)] backdrop-blur md:hidden">
        {{-- The bottom bar has room for 6 links; the others (Services, Company details) are in the side menu --}}
        @php $bottomMenu = array_slice($menu, 0, 6); @endphp
        <div class="grid {{ $bottomColumns[count($bottomMenu)] }}">
            @foreach ($bottomMenu as $item)
                <a href="{{ route($item[0]) }}"
                   class="flex flex-col items-center gap-1 py-2.5 text-xs {{ $item[3] ? 'font-semibold text-brand-700' : 'font-medium text-gray-500' }}">
                    <span class="relative flex h-8 w-12 items-center justify-center rounded-full {{ $item[3] ? 'bg-brand-50' : '' }}">
                        <x-icon :name="$item[2]" class="h-5 w-5" />
                        @if ($item[4] > 0)<span class="absolute -right-0.5 -top-1 rounded-full bg-red-500 px-1.5 text-[10px] font-bold text-white">{{ $item[4] }}</span>@endif
                    </span>
                    {{ $item[1] }}
                </a>
            @endforeach
        </div>
    </nav>
    @endif

</body>
</html>
