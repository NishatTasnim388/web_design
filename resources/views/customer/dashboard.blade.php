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

    {{-- What the customer should do now: answer an offer, pay, check work. Only when there is something. --}}
    @if ($nextSteps->isNotEmpty())
        <x-next-steps :steps="$nextSteps" title="Waiting for you" />
    @endif

    {{-- 2. Numbers --}}
    <div class="mb-8 grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
        <x-stat-card label="All orders" :value="$stats['total']" icon="clipboard" />
        <x-stat-card label="Need your action" :value="$stats['action']" icon="info" color="amber" />
        <x-stat-card label="In progress" :value="$stats['progress']" icon="clock" color="sky" />
        <x-stat-card label="Completed" :value="$stats['completed']" icon="trophy" color="green" />
    </div>

    {{-- 3. My projects: for every order on the way, the stage tracker, a progress bar and the payment status (plan Day 36) --}}
    @if ($activeOrders->isNotEmpty())
        <h2 class="mb-4 text-lg font-semibold text-gray-900">My projects</h2>
        <div class="mb-8 space-y-4">
            @foreach ($activeOrders as $order)
                @php
                    $advancePaid = $order->payments->where('type', 'advance')->where('status', 'Paid')->isNotEmpty();
                    $finalPaid = $order->payments->where('type', 'final')->where('status', 'Paid')->isNotEmpty();

                    // A payment waits for the customer: the advance after accepting the offer, the final 70% after approving the preview.
                    // This is the most important thing for the customer, so it gets a coloured "Pay now" box.
                    $payDue = null;
                    if ($order->status == \App\Models\Order::ACCEPTED && ! $advancePaid) {
                        $payDue = ['Pay the 30% advance to start your project', $order->advanceAmount()];
                    } elseif ($order->status == \App\Models\Order::PREVIEW_APPROVED && ! $finalPaid) {
                        $payDue = ['Pay the remaining 70% to get your website', $order->finalAmount()];
                    }
                @endphp
                <div class="card p-5 sm:p-6 {{ $order->statusAccent() }} {{ $payDue ? 'ring-2 ring-amber-400 shadow-lg shadow-amber-200/50' : '' }}">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0">
                            <a href="{{ route('customer.orders.show', $order) }}" class="font-semibold text-gray-900 hover:text-brand-700">{{ $order->service->name }}</a>
                            <p class="text-sm text-gray-500">Order #{{ $order->id }} · {{ $order->price ? number_format($order->price) . ' BDT' : 'No price yet' }}</p>
                        </div>
                        <x-status-badge :order="$order" />
                    </div>

                    {{-- Payment due: a box that stands out, with the amount and a button to the order page where the customer pays --}}
                    @if ($payDue)
                        <div class="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-amber-300 bg-amber-50 p-4">
                            <div class="flex min-w-0 items-center gap-3">
                                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-amber-400 text-white"><x-icon name="shield" class="h-5 w-5" /></span>
                                <div class="min-w-0">
                                    <p class="font-semibold text-amber-900">{{ $payDue[0] }}</p>
                                    <p class="text-sm text-amber-800">Amount to pay: <strong>{{ number_format($payDue[1]) }} BDT</strong></p>
                                </div>
                            </div>
                            <a href="{{ route('customer.orders.show', $order) }}" class="btn btn-primary">Pay now <x-icon name="arrow-right" class="h-4 w-4" /></a>
                        </div>
                    @endif

                    <x-progress-bar :value="$order->workflowPercent()" class="mt-4" />
                    <div class="mt-4">
                        <x-workflow-tracker :order="$order" />
                    </div>

                    <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-line pt-4 text-sm">
                        <div class="flex flex-wrap gap-2">
                            @if ($order->price)
                                <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $advancePaid ? 'bg-green-50 text-green-700' : ($payDue ? 'bg-amber-400 text-white shadow-sm' : 'bg-amber-50 text-amber-700') }}">
                                    30% advance: {{ $advancePaid ? 'Paid' : 'Not paid' }}
                                </span>
                                <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $finalPaid ? 'bg-green-50 text-green-700' : 'bg-gray-100 text-gray-600' }}">
                                    70% final: {{ $finalPaid ? 'Paid' : 'Not paid' }}
                                </span>
                            @endif
                        </div>
                        <a href="{{ route('customer.orders.show', $order) }}" class="inline-flex items-center gap-1 font-semibold text-brand-600 hover:text-brand-700">
                            Open <x-icon name="arrow-right" class="h-4 w-4" />
                        </a>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    {{-- 4. Latest orders --}}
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
