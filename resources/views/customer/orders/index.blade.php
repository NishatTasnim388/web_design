{{--
    My Orders page: GET /customer/orders  (requirement 6.8)
    OrderController@index gives $orders. Each order is a short card; "View details" opens the Order Detail page.
--}}
@extends('layouts.dashboard')

@section('title', 'My Orders')

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">My Orders</h1>
            <p class="text-gray-600">Follow each website order from request to delivery.</p>
        </div>
        <a href="{{ route('customer.orders.create') }}" class="rounded-md bg-blue-600 px-5 py-2.5 font-semibold text-white hover:bg-blue-700">Place a new order</a>
    </div>

    {{-- Payment result: green for success, red for failed, yellow for cancelled --}}
    @if ($paymentMessage)
        @php
            $color = 'bg-yellow-50 text-yellow-800';
            if ($payment == 'success') {
                $color = 'bg-green-50 text-green-800';
            }
            if ($payment == 'failed') {
                $color = 'bg-red-50 text-red-700';
            }
        @endphp
        <div class="mb-4 flex items-start justify-between gap-3 rounded-md p-4 text-sm {{ $color }}">
            <p>
                @if ($paymentOrderId)
                    <strong>Order #{{ $paymentOrderId }}:</strong>
                @endif
                {{ $paymentMessage }}
            </p>
            {{-- Opening the page without ?payment=... hides the message --}}
            <a href="{{ route('customer.orders.index') }}" class="font-semibold" aria-label="Close">✕</a>
        </div>
    @endif

    @if ($orders->isEmpty())
        <p class="py-8 text-center text-gray-500">You have not placed any orders yet.</p>
    @endif

    <div class="space-y-4">
        @foreach ($orders as $order)
            <div class="rounded-lg bg-white p-6 shadow-sm">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div>
                        <p class="text-sm text-gray-500">Order #{{ $order->id }} · placed {{ $order->created_at->format('Y-m-d') }}</p>
                        <h2 class="text-lg font-semibold text-gray-800">{{ $order->service->name }}</h2>
                    </div>
                    <x-status-badge :order="$order" />
                </div>

                {{-- Price and deadline appear only after the admin sends an offer. --}}
                <dl class="mt-4 grid gap-3 sm:grid-cols-3">
                    <x-info-item label="Your budget idea" :value="$order->budget_idea ?: '-'" />
                    @if ($order->price)
                        <x-info-item label="Price" :value="number_format($order->price) . ' BDT'" />
                        <x-info-item label="Deadline" :value="$order->deadline->format('Y-m-d')" />
                    @else
                        <x-info-item label="Price" value="Not set yet" />
                        <x-info-item label="Deadline" value="Not set yet" />
                    @endif
                </dl>

                <div class="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-md bg-gray-50 p-3 text-sm">
                    {{-- Offered and Accepted orders need the customer to do something: show that in blue --}}
                    @if ($order->status == 'Offered' || $order->status == 'Accepted')
                        <p class="font-semibold text-blue-700">{{ $order->nextStep() }}</p>
                    @else
                        <p class="text-gray-700">{{ $order->nextStep() }}</p>
                    @endif
                    <a href="{{ route('customer.orders.show', $order) }}" class="font-semibold text-blue-600 hover:underline">View details →</a>
                </div>
            </div>
        @endforeach
    </div>
@endsection
