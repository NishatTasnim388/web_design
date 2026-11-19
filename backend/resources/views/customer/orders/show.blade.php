{{--
    Order Detail page: GET /customer/orders/{id}
    OrderController@show gives $order and $payments.
--}}
@extends('layouts.dashboard')

@section('title', 'Order #' . $order->id)

@section('content')
    <div class="mx-auto max-w-3xl">
        <a href="{{ route('customer.orders.index') }}" class="text-sm text-blue-600 hover:underline">← My orders</a>

        {{-- 1. Title and status --}}
        <div class="my-4 flex flex-wrap items-center justify-between gap-2">
            <h1 class="text-2xl font-bold text-gray-800">Order #{{ $order->id }}</h1>
            <x-status-badge :order="$order" />
        </div>

        {{-- 2. What happens next, plus the buttons for this status --}}
        <div class="mb-6 rounded-lg bg-white p-6 shadow-sm">
            <h2 class="mb-2 font-semibold text-gray-800">What happens next</h2>
            <p class="text-sm text-gray-700">{{ $order->nextStep() }}</p>

            @if ($order->rejection_reason)
                <p class="mt-2 text-sm text-red-700">Reason: {{ $order->rejection_reason }}</p>
            @endif

            {{-- Offered: show the payment split and the Accept / Decline buttons --}}
            @if ($order->status == 'Offered')
                <div class="mt-4 rounded-md border border-blue-200 bg-blue-50 p-4 text-sm">
                    <p class="text-gray-700">
                        If you accept, you pay <strong>{{ number_format($order->advanceAmount()) }} BDT</strong> (30%) now to start the work,
                        and <strong>{{ number_format($order->finalAmount()) }} BDT</strong> (70%) after you approve the preview.
                    </p>
                    <div class="mt-3 flex flex-wrap gap-3">
                        <form method="POST" action="{{ route('customer.orders.accept', $order) }}">
                            @csrf
                            <button type="submit" class="rounded-md bg-blue-600 px-5 py-2.5 font-semibold text-white hover:bg-blue-700">Accept offer</button>
                        </form>
                        {{-- onsubmit + confirm(): the browser asks "are you sure?" before sending --}}
                        <form method="POST" action="{{ route('customer.orders.decline', $order) }}"
                              onsubmit="return confirm('Decline this offer? The order will be cancelled.')">
                            @csrf
                            <button type="submit" class="rounded-md border border-blue-600 bg-white px-5 py-2.5 font-semibold text-blue-600 hover:bg-blue-50">Decline</button>
                        </form>
                    </div>
                </div>
            @endif

            {{-- Accepted: pay the 30% advance. The button sends the customer to the SSLCOMMERZ page. --}}
            @if ($order->status == 'Accepted')
                <div class="mt-4 rounded-md border border-indigo-200 bg-indigo-50 p-4 text-sm">
                    <p class="text-gray-700">
                        Advance payment (30%): <strong>{{ number_format($order->advanceAmount()) }} BDT</strong>.
                        You can pay by card, bKash, Nagad or internet banking on the secure SSLCOMMERZ page.
                    </p>
                    <form method="POST" action="{{ route('customer.orders.pay-advance', $order) }}" class="mt-3">
                        @csrf
                        <button type="submit" class="rounded-md bg-blue-600 px-5 py-2.5 font-semibold text-white hover:bg-blue-700">
                            Pay {{ number_format($order->advanceAmount()) }} BDT
                        </button>
                    </form>
                </div>
            @endif
        </div>

        {{-- 3. Order details --}}
        <div class="mb-6 rounded-lg bg-white p-6 shadow-sm">
            <dl class="grid gap-4 sm:grid-cols-2">
                <x-info-item label="Service" :value="$order->service->name" />
                <x-info-item label="Placed on" :value="$order->created_at->format('Y-m-d')" />
                <x-info-item label="Your budget idea" :value="$order->budget_idea ?: '-'" />
                @if ($order->price)
                    <x-info-item label="Price" :value="number_format($order->price) . ' BDT'" />
                    <x-info-item label="Deadline" :value="$order->deadline->format('Y-m-d')" />
                @else
                    <x-info-item label="Price" value="Not set yet" />
                    <x-info-item label="Deadline" value="Not set yet" />
                @endif
            </dl>

            {{-- whitespace-pre-line keeps the customer's line breaks --}}
            <div class="mt-5">
                <h3 class="mb-1 text-sm text-gray-500">Your requirements</h3>
                <p class="whitespace-pre-line text-gray-800">{{ $order->requirements }}</p>
            </div>
            @if ($order->reference_links)
                <div class="mt-5">
                    <h3 class="mb-1 text-sm text-gray-500">Reference links</h3>
                    <p class="whitespace-pre-line text-gray-800">{{ $order->reference_links }}</p>
                </div>
            @endif
        </div>

        {{-- 4. Payment history --}}
        <div class="rounded-lg bg-white p-6 shadow-sm">
            <h2 class="mb-3 font-semibold text-gray-800">Payments</h2>

            @if ($payments->isEmpty())
                <p class="text-sm text-gray-500">No payments yet.</p>
            @else
                {{-- overflow-x-auto: on a phone the table scrolls sideways inside this box --}}
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[480px] text-left text-sm">
                        <thead class="border-b text-gray-600">
                            <tr>
                                <th class="py-2">Date</th>
                                <th class="py-2">Type</th>
                                <th class="py-2">Amount</th>
                                <th class="py-2">Status</th>
                                <th class="py-2">Transaction</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($payments as $payment)
                                @php
                                    $color = 'text-yellow-700';
                                    if ($payment->status == 'Paid') {
                                        $color = 'text-green-700';
                                    }
                                    if ($payment->status == 'Failed') {
                                        $color = 'text-red-700';
                                    }
                                @endphp
                                <tr class="border-b last:border-0">
                                    <td class="py-2">{{ $payment->created_at->format('Y-m-d') }}</td>
                                    <td class="py-2 capitalize">{{ $payment->type }}</td>
                                    <td class="py-2">{{ number_format($payment->amount) }} BDT</td>
                                    <td class="py-2 font-semibold {{ $color }}">{{ $payment->status }}</td>
                                    <td class="py-2 text-xs text-gray-500">{{ $payment->transaction_id }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
@endsection
