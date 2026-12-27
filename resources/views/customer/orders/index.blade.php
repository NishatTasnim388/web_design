{{--
    My Orders page: GET /customer/orders  (requirement 6.8)
    OrderController@index gives $orders. Each order is a short card; the card opens the Order Detail page.
--}}
@extends('layouts.dashboard')

@section('title', 'My Orders')

@section('content')
    <div class="mb-8 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="page-title flex items-center gap-3"><x-page-icon name="clipboard" color="emerald" /> <span class="min-w-0">My Orders</span></h1>
            <p class="page-subtitle">Follow each website order from request to delivery.</p>
        </div>
        <a href="{{ route('customer.orders.create') }}" class="btn btn-primary"><x-icon name="plus" class="h-4 w-4" /> Place a new order</a>
    </div>

    {{-- Payment result: green for success, red for failed, yellow for cancelled or still checking --}}
    @if ($paymentMessage)
        @php
            $color = 'border-amber-200 bg-amber-50 text-amber-800';
            $icon = 'info';
            if ($payment == 'success') {
                $color = 'border-green-200 bg-green-50 text-green-800';
                $icon = 'check-circle';
            }
            if ($payment == 'failed') {
                $color = 'border-red-200 bg-red-50 text-red-800';
                $icon = 'x-circle';
            }
        @endphp
        <div class="mb-6 flex items-start gap-3 rounded-xl border p-4 text-sm {{ $color }}">
            <x-icon :name="$icon" class="h-5 w-5" />
            <p class="flex-1">
                @if ($paymentOrderId)
                    <strong>Order #{{ $paymentOrderId }}:</strong>
                @endif
                {{ $paymentMessage }}
            </p>
            {{-- Opening the page without ?payment=... hides the message --}}
            <a href="{{ route('customer.orders.index') }}" class="opacity-60 hover:opacity-100" aria-label="Close"><x-icon name="x" class="h-5 w-5" /></a>
        </div>
    @endif

    {{-- Search and status filter (shown when the customer has orders, or is searching) --}}
    @if ($orders->isNotEmpty() || $q || $status)
        <div class="mb-6 flex flex-wrap items-center gap-3">
            <x-search-box :action="route('customer.orders.index')" :q="$q" placeholder="Order no or service" :keep="['status' => $status]" />
            <form method="GET" action="{{ route('customer.orders.index') }}" class="flex items-center gap-2">
                <input type="hidden" name="q" value="{{ $q }}">
                <select name="status" onchange="this.form.submit()" class="form-field w-auto border-gray-300 py-2" aria-label="Status">
                    <option value="">All statuses</option>
                    @foreach (\App\Models\Order::STATUSES as $s)
                        <option value="{{ $s }}" @selected($status == $s)>{{ $s }}</option>
                    @endforeach
                </select>
            </form>
        </div>
    @endif

    <div id="live-results">
    @if ($orders->isEmpty() && ($q || $status))
        <div class="card px-6 py-12 text-center text-gray-500">No order matches your search.</div>
    @elseif ($orders->isEmpty())
        <div class="card px-6 py-16 text-center">
            <x-icon name="clipboard" class="mx-auto h-10 w-10 text-gray-300" />
            <p class="mt-3 text-gray-500">You have not placed any orders yet.</p>
            <a href="{{ route('customer.orders.create') }}" class="btn btn-primary mt-5">Place your first order</a>
        </div>
    @endif

    <div class="grid gap-5 lg:grid-cols-2">
        @foreach ($orders as $order)
            {{-- Orders that wait for the customer (see Order::CUSTOMER_ACTION_STATUSES) are shown in colour --}}
            @php
                $needsAction = in_array($order->status, \App\Models\Order::CUSTOMER_ACTION_STATUSES);
            @endphp
            <a href="{{ route('customer.orders.show', $order) }}"
               class="card group flex min-w-0 flex-col p-6 transition hover:shadow-lg hover:shadow-brand-600/10 {{ $order->statusAccent() }}">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-xs font-medium text-gray-400">Order #{{ $order->id }} · {{ $order->created_at->format('d M Y') }}</p>
                        <h2 class="mt-1 text-lg font-semibold text-gray-900">{{ $order->service->name }}</h2>
                    </div>
                    <x-status-badge :order="$order" />
                </div>

                {{-- Price and deadline appear only after the admin sends an offer. --}}
                <dl class="mt-5 grid grid-cols-3 gap-3 rounded-xl border border-line bg-soft p-3">
                    <x-info-item label="Budget idea" :value="$order->budget_idea ?: '-'" />
                    @if ($order->price)
                        <x-info-item label="Price" :value="number_format($order->price) . ' BDT'" />
                        <x-info-item label="Deadline" :value="$order->deadline?->format('d M Y') ?? 'Not set yet'" />
                    @else
                        <x-info-item label="Price" value="Not set yet" />
                        <x-info-item label="Deadline" value="Not set yet" />
                    @endif
                </dl>

                <div class="mt-5 flex items-center justify-between gap-3 rounded-xl p-3 text-sm {{ $needsAction ? 'bg-brand-50 font-medium text-brand-800' : 'bg-soft text-gray-600' }}">
                    <p>{{ $order->nextStep() }}</p>
                    <x-icon name="arrow-right" class="h-4 w-4 shrink-0 transition group-hover:translate-x-1" />
                </div>
            </a>
        @endforeach
    </div>
    </div>
@endsection
