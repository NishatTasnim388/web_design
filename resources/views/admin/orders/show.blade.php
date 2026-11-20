{{--
    One order for the admin: GET /admin/orders/{id}
    A Pending order also shows the two review forms: Approve (price + deadline) and Reject (reason).
    The rules are in app/Http/Requests/Admin/ApproveOrderRequest.php and RejectOrderRequest.php
--}}
@extends('layouts.dashboard')

@section('title', 'Order #' . $order->id)

@section('content')
    <div class="mx-auto max-w-3xl">
        <a href="{{ route('admin.orders.index') }}" class="text-sm text-blue-600 hover:underline">← All orders</a>

        <div class="my-4 flex flex-wrap items-center justify-between gap-2">
            <h1 class="text-2xl font-bold text-gray-800">Order #{{ $order->id }}</h1>
            <x-status-badge :order="$order" />
        </div>

        {{-- 1. Order and customer details --}}
        <div class="mb-6 rounded-lg bg-white p-6 shadow-sm">
            <dl class="grid gap-4 sm:grid-cols-2">
                <x-info-item label="Service" :value="$order->service->name" />
                <x-info-item label="Placed on" :value="$order->created_at->format('Y-m-d')" />
                <x-info-item label="Customer" :value="$order->customer->name" />
                <x-info-item label="Contact" :value="$order->customer->email . ' · ' . $order->customer->phone" />
                <x-info-item label="Budget idea" :value="$order->budget_idea ?: '-'" />
                @if ($order->price)
                    <x-info-item label="Price / Deadline" :value="number_format($order->price) . ' BDT · ' . $order->deadline->format('Y-m-d')" />
                @endif
            </dl>

            <div class="mt-5">
                <h3 class="mb-1 text-sm text-gray-500">Requirements</h3>
                <p class="whitespace-pre-line text-gray-800">{{ $order->requirements }}</p>
            </div>
            @if ($order->reference_links)
                <div class="mt-5">
                    <h3 class="mb-1 text-sm text-gray-500">Reference links</h3>
                    <p class="whitespace-pre-line text-gray-800">{{ $order->reference_links }}</p>
                </div>
            @endif
            @if ($order->rejection_reason)
                <div class="mt-5">
                    <h3 class="mb-1 text-sm text-gray-500">Rejection reason</h3>
                    <p class="whitespace-pre-line text-gray-800">{{ $order->rejection_reason }}</p>
                </div>
            @endif
        </div>

        {{-- 2. The review forms: only while the order is Pending (same rule as the controller) --}}
        @if ($order->status == 'Pending')
            <div class="grid gap-6 md:grid-cols-2">

                {{-- Approve: price + deadline --}}
                <div class="rounded-lg bg-white p-6 shadow-sm">
                    <h2 class="mb-4 text-lg font-semibold text-gray-800">Approve and send an offer</h2>
                    <form method="POST" action="{{ route('admin.orders.approve', $order) }}" novalidate>
                        @csrf
                        <x-form-input label="Price (BDT)" name="price" type="number" min="1" />
                        {{-- min = tomorrow: the date picker does not allow today or an earlier day --}}
                        <x-form-input label="Deadline" name="deadline" type="date" :min="now()->addDay()->format('Y-m-d')" />

                        {{-- app.js fills this line while the admin types the price --}}
                        <p id="split-preview" class="mb-4 text-sm text-gray-600"></p>

                        <button type="submit" class="w-full rounded-md bg-blue-600 py-2.5 font-semibold text-white hover:bg-blue-700">
                            Send offer to customer
                        </button>
                    </form>
                </div>

                {{-- Reject: a reason the customer will see --}}
                <div class="rounded-lg bg-white p-6 shadow-sm">
                    <h2 class="mb-4 text-lg font-semibold text-gray-800">Reject this order</h2>
                    <form method="POST" action="{{ route('admin.orders.reject', $order) }}" novalidate
                          onsubmit="return confirm('Reject this order? The customer will see your reason.')">
                        @csrf
                        <x-form-textarea label="Reason for rejection" name="rejection_reason" rows="5"
                            hint="The customer will see this message." />
                        <button type="submit" class="w-full rounded-md bg-gray-800 py-2.5 font-semibold text-white hover:bg-gray-900">
                            Reject order
                        </button>
                    </form>
                </div>

            </div>
        @endif
    </div>
@endsection
