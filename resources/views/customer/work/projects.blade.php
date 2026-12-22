{{--
    My Projects: GET /customer/projects  (Customer\WorkController@projects)
    How far each running website is (every part with its status), and the delivered ones.
--}}
@extends('layouts.dashboard')

@section('title', 'My Projects')

@section('content')
    <div class="mb-6">
        <h1 class="page-title flex items-center gap-3"><x-page-icon name="briefcase" color="sky" /> <span class="min-w-0">My Projects</span></h1>
        <p class="page-subtitle">Follow the work on your websites, part by part.</p>
    </div>

    <div class="space-y-6">
        @forelse ($running as $order)
            <div class="space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="min-w-0">
                        <h2 class="font-display text-xl font-bold text-gray-900">{{ $order->service->name }}</h2>
                        <p class="text-sm text-gray-500">Order #{{ $order->id }}@if ($order->deadline) · ready by {{ $order->deadline->format('d M Y') }}@endif</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <x-status-badge :order="$order" />
                        @if (($waiting[$order->id] ?? 0) > 0)
                            <a href="{{ route('customer.work.index') }}" class="btn btn-primary px-3 py-1.5 text-xs">{{ $waiting[$order->id] }} to check</a>
                        @endif
                        <a href="{{ route('customer.orders.show', $order) }}" class="btn btn-outline px-3 py-1.5 text-xs">Open order</a>
                    </div>
                </div>
                <x-work-progress :project="$order->project" :tasks="$order->project->tasks->sortBy('due_date')->values()" />
            </div>
        @empty
            <div class="card px-6 py-14 text-center">
                <x-icon name="briefcase" class="mx-auto h-10 w-10 text-gray-300" />
                <p class="mt-3 font-medium text-gray-700">No website is being built right now</p>
                <p class="mt-1 text-sm text-gray-500">Work starts when you pay the 30% advance of an accepted offer.</p>
                <a href="{{ route('customer.orders.index') }}" class="btn btn-outline mt-4">My orders</a>
            </div>
        @endforelse

        @if ($delivered->isNotEmpty())
            <div class="card p-6">
                <h2 class="font-semibold text-gray-900">Delivered</h2>
                <ul class="mt-3 divide-y divide-line">
                    @foreach ($delivered as $order)
                        <li class="flex flex-wrap items-center justify-between gap-2 py-3">
                            <span class="text-sm"><strong class="text-gray-900">{{ $order->service->name }}</strong> <span class="text-gray-500">· Order #{{ $order->id }}</span></span>
                            <span class="flex items-center gap-3">
                                @if ($order->delivery_link)
                                    <a href="{{ $order->delivery_link }}" target="_blank" rel="noopener noreferrer" class="text-sm font-semibold text-green-700 hover:underline">Visit website</a>
                                @endif
                                <a href="{{ route('customer.orders.show', $order) }}" class="text-sm font-semibold text-brand-600 hover:text-brand-700">Open</a>
                            </span>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>
@endsection
