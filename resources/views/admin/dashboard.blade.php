{{-- Admin dashboard: GET /admin  (DashboardController@admin gives $stats and $latestOrders) --}}
@extends('layouts.dashboard')

@section('title', 'Admin Dashboard')

@section('content')
    <div class="mb-8 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="page-title">Dashboard</h1>
            <p class="page-subtitle">Hello {{ auth()->user()->name }}, here is how the company is doing.</p>
        </div>
        <div class="flex flex-wrap gap-3">
            <a href="{{ route('admin.orders.index') }}" class="btn btn-outline">All orders</a>
            <a href="{{ route('admin.orders.index', ['status' => 'Pending']) }}" class="btn btn-primary">
                <x-icon name="inbox" class="h-4 w-4" /> Review new orders
            </a>
        </div>
    </div>

    {{-- 1. Numbers --}}
    <div class="mb-8 grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
        <x-stat-card label="New orders to review" :value="$stats['pending']" icon="inbox" color="amber" />
        <x-stat-card label="Projects in progress" :value="$stats['progress']" icon="briefcase" color="sky" />
        <x-stat-card label="Completed" :value="$stats['completed']" icon="trophy" color="green" />
        <x-stat-card label="Received (BDT)" :value="number_format($stats['received'])" icon="banknotes" />
    </div>

    {{-- 2. Latest orders --}}
    <div class="card overflow-hidden">
        <div class="flex items-center justify-between border-b border-gray-100 px-6 py-4">
            <h2 class="font-semibold text-gray-900">Latest orders</h2>
            <a href="{{ route('admin.orders.index') }}" class="text-sm font-semibold text-brand-600 hover:text-brand-700">View all</a>
        </div>

        @if ($latestOrders->isEmpty())
            <p class="px-6 py-14 text-center text-gray-500">No orders yet.</p>
        @else
            {{-- On a phone: a simple list (md:hidden). The table is shown from "md" screens up. --}}
            <ul class="divide-y divide-gray-100 md:hidden">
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
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($latestOrders as $order)
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 font-semibold text-gray-900">#{{ $order->id }}</td>
                                <td class="px-6 py-4">
                                    <p class="font-medium text-gray-900">{{ $order->customer->name }}</p>
                                    <p class="text-gray-500">{{ $order->service->name }}</p>
                                </td>
                                <td class="px-6 py-4"><x-status-badge :order="$order" /></td>
                                <td class="px-6 py-4 text-right">
                                    <a href="{{ route('admin.orders.show', $order) }}" class="font-semibold text-brand-600 hover:text-brand-700">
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
