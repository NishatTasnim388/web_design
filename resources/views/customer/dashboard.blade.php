{{-- Customer dashboard: GET /customer  (DashboardController@customer gives $stats and $latestOrders) --}}
@extends('layouts.dashboard')

@section('title', 'Dashboard')

@section('content')
    {{-- 1. Welcome banner --}}
    <div class="relative mb-6 overflow-hidden rounded-2xl bg-gradient-to-br from-brand-800 via-brand-600 to-sky-500 p-5 text-white sm:mb-8 sm:p-8">
        <div class="pointer-events-none absolute -right-12 -top-12 h-56 w-56 rounded-full bg-white/10 blur-2xl"></div>
        <div class="pointer-events-none absolute -bottom-16 left-1/3 h-40 w-40 rounded-full bg-pink-400/25 blur-2xl"></div>
        <p class="relative text-sm text-brand-100">Customer dashboard</p>
        <h1 class="relative mt-1 text-xl font-bold sm:text-2xl md:text-3xl">Welcome, {{ auth()->user()->name }}</h1>
        <p class="relative mt-2 max-w-xl text-sm text-brand-100 sm:text-base">Place an order and follow your website project from the offer to the final delivery.</p>
        {{-- Phone: two equal buttons side by side (grid-cols-2). Bigger screens: normal buttons in a row. --}}
        <div class="relative mt-6 grid grid-cols-2 gap-3 sm:flex">
            <a href="{{ route('customer.orders.create') }}" class="btn btn-white px-3"><x-icon name="plus" class="h-4 w-4" /> New order</a>
            <a href="{{ route('customer.orders.index') }}" class="btn border border-white/40 px-3 text-white hover:bg-white/10">My orders</a>
        </div>
    </div>

    {{-- 2. Numbers --}}
    <div class="mb-8 grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
        <x-stat-card label="All orders" :value="$stats['total']" icon="clipboard" />
        <x-stat-card label="Need your action" :value="$stats['action']" icon="info" color="amber" />
        <x-stat-card label="In progress" :value="$stats['progress']" icon="clock" color="sky" />
        <x-stat-card label="Completed" :value="$stats['completed']" icon="trophy" color="green" />
    </div>

    {{-- 3. Latest orders --}}
    <div class="card">
        <div class="card-header">
            <h2 class="font-semibold text-gray-900">Latest orders</h2>
            <a href="{{ route('customer.orders.index') }}" class="text-sm font-semibold text-brand-600 hover:text-brand-700">View all</a>
        </div>

        @if ($latestOrders->isEmpty())
            <div class="px-6 py-14 text-center">
                <x-icon name="clipboard" class="mx-auto h-10 w-10 text-gray-300" />
                <p class="mt-3 text-gray-500">You have not placed any orders yet.</p>
                <a href="{{ route('customer.orders.create') }}" class="btn btn-primary mt-5">Place your first order</a>
            </div>
        @else
            <ul class="divide-y divide-line">
                @foreach ($latestOrders as $order)
                    <li>
                        <a href="{{ route('customer.orders.show', $order) }}" class="flex flex-wrap items-center justify-between gap-3 px-6 py-4 hover:bg-soft">
                            <div>
                                <p class="font-semibold text-gray-900">{{ $order->service->name }}</p>
                                <p class="text-sm text-gray-500">Order #{{ $order->id }} · {{ $order->nextStep() }}</p>
                            </div>
                            <x-status-badge :order="$order" />
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
@endsection
