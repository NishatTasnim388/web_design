{{-- Admin dashboard: GET /admin  (DashboardController@admin gives $stats and $latestOrders) --}}
@extends('layouts.dashboard')

@section('title', 'Admin Dashboard')

@section('content')
    {{-- Welcome banner --}}
    <div class="relative mb-6 overflow-hidden rounded-2xl bg-gradient-to-br from-brand-900 via-brand-700 to-sky-500 p-5 text-white sm:mb-8 sm:p-8">
        <div class="pointer-events-none absolute -right-12 -top-12 h-56 w-56 rounded-full bg-white/10 blur-2xl"></div>
        <div class="pointer-events-none absolute -bottom-16 left-1/3 h-40 w-40 rounded-full bg-pink-400/20 blur-2xl"></div>
        <div class="relative flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-sm text-blue-100">Admin dashboard</p>
                <h1 class="mt-1 text-xl font-bold sm:text-2xl md:text-3xl">Hello, {{ auth()->user()->name }}</h1>
                <p class="mt-2 max-w-xl text-sm text-blue-100 sm:text-base">Here is how the company is doing today.</p>
            </div>
            <div class="grid w-full grid-cols-2 gap-3 sm:flex sm:w-auto">
                <a href="{{ route('admin.orders.index', ['status' => 'Pending']) }}" class="btn btn-white px-3">
                    <x-icon name="inbox" class="h-4 w-4" /> New orders
                </a>
                <a href="{{ route('admin.orders.index') }}" class="btn border border-white/40 px-3 text-white hover:bg-white/10">All orders</a>
            </div>
        </div>
    </div>

    {{-- To-do list: new orders, cash to confirm, tasks to add or review, previews and deliveries to send --}}
    <x-next-steps :steps="$nextSteps" empty="All done. New orders and handed-in work will show here." />

    {{-- 1. Numbers --}}
    <div class="mb-8 grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
        <x-stat-card label="New orders to review" :value="$stats['pending']" icon="inbox" color="amber" />
        <x-stat-card label="Projects in progress" :value="$stats['progress']" icon="briefcase" color="sky" />
        <x-stat-card label="Completed" :value="$stats['completed']" icon="trophy" color="green" />
        <x-stat-card label="Received (BDT)" :value="number_format($stats['received'])" icon="banknotes" />
    </div>

    {{-- Deadline warning: red = the date has passed, amber = due within 3 days --}}
    @if ($dueOrders->isNotEmpty() || $dueTasks->isNotEmpty())
        <div class="card mb-8 border-t-4 border-t-amber-400 p-5 sm:p-6">
            <h2 class="flex items-center gap-2 font-semibold text-gray-900"><x-icon name="clock" class="h-5 w-5 text-amber-600" /> Deadline warning</h2>
            <ul class="mt-3 max-h-72 divide-y divide-line overflow-y-auto text-sm">
                @foreach ($dueOrders as $order)
                    @php $late = $order->deadline->isPast() && ! $order->deadline->isToday(); @endphp
                    <li><a href="{{ route('admin.orders.show', $order) }}" class="flex flex-wrap justify-between gap-2 py-2 hover:underline">
                        <span>Order #{{ $order->id }} · {{ $order->service->name }} · {{ $order->customer->name }}</span>
                        <span class="font-semibold {{ $late ? 'text-red-600' : 'text-amber-700' }}">{{ $late ? 'Late' : 'Due' }} {{ $order->deadline->format('d M Y') }}</span>
                    </a></li>
                @endforeach
                @foreach ($dueTasks as $task)
                    <li><a href="{{ route('admin.projects.show', $task->project_id) }}" class="flex flex-wrap justify-between gap-2 py-2 hover:underline">
                        <span>Task: {{ $task->title }} · {{ $task->assignee->name }}</span>
                        <span class="font-semibold {{ $task->isOverdue() ? 'text-red-600' : 'text-amber-700' }}">{{ $task->isOverdue() ? 'Late' : 'Due' }} {{ $task->due_date->format('d M Y') }}</span>
                    </a></li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- 2. Latest orders --}}
    <div class="card overflow-hidden">
        <div class="card-header">
            <h2 class="font-semibold text-gray-900">Latest orders</h2>
            <a href="{{ route('admin.orders.index') }}" class="text-sm font-semibold text-brand-600 hover:text-brand-700">View all</a>
        </div>

        @if ($latestOrders->isEmpty())
            <p class="px-6 py-14 text-center text-gray-500">No orders yet.</p>
        @else
            {{-- On a phone: a simple list (md:hidden). The table is shown from "md" screens up. --}}
            <ul class="divide-y divide-line md:hidden">
                @foreach ($latestOrders as $order)
                    <li>
                        <a href="{{ route('admin.orders.show', $order) }}" class="flex items-center justify-between gap-3 px-5 py-4">
                            <div class="min-w-0">
                                <p class="truncate font-semibold text-gray-900">#{{ $order->id }} · {{ $order->customer->name }}</p>
                                <p class="truncate text-sm text-gray-500">{{ $order->service->name }}</p>
                            </div>
                            <x-status-badge :order="$order" />
                        </a>
                    </li>
                @endforeach
            </ul>

            <div class="hidden overflow-x-auto md:block">
                <table class="w-full min-w-[560px] text-left text-sm">
                    <tbody class="divide-y divide-line">
                        @foreach ($latestOrders as $order)
                            {{-- Every cell is a link to the order, so the whole row is clickable (name, status, everything) --}}
                            @php $orderUrl = route('admin.orders.show', $order); @endphp
                            <tr class="even:bg-soft hover:bg-brand-50">
                                <td class="p-0 font-semibold text-gray-900"><a href="{{ $orderUrl }}" class="block px-6 py-4">#{{ $order->id }}</a></td>
                                <td class="p-0">
                                    <a href="{{ $orderUrl }}" class="block px-6 py-4">
                                        <p class="font-medium text-gray-900">{{ $order->customer->name }}</p>
                                        <p class="text-gray-500">{{ $order->service->name }}</p>
                                    </a>
                                </td>
                                <td class="p-0"><a href="{{ $orderUrl }}" class="block px-6 py-4"><x-status-badge :order="$order" /></a></td>
                                <td class="p-0 text-right">
                                    <a href="{{ $orderUrl }}" class="block px-6 py-4 font-semibold text-brand-600 hover:text-brand-700">
                                        {{ $order->status == 'Pending' ? 'Review' : 'View' }}
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection
