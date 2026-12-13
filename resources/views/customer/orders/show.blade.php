{{--
    Order Detail page: GET /customer/orders/{id}
    OrderController@show gives $order and $payments.
--}}
@extends('layouts.dashboard')

@section('title', 'Order #' . $order->id)

@section('content')
    <a href="{{ route('customer.orders.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-gray-500 hover:text-gray-900">
        <x-icon name="arrow-left" class="h-4 w-4" /> My orders
    </a>

    {{-- 1. Title and status --}}
    <div class="mb-6 mt-3 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="page-title flex items-center gap-3"><x-page-icon name="clipboard" color="brand" /> <span class="min-w-0">Order #{{ $order->id }}</span></h1>
            <p class="page-subtitle">{{ $order->service->name }} · placed {{ $order->created_at->format('d M Y') }}</p>
        </div>
        <x-status-badge :order="$order" />
    </div>

    {{-- Phone and tablet only (lg:hidden): the price and deadline at the top,
         because the Summary box on the right would be at the very bottom of the page. --}}
    <dl class="card mb-4 grid grid-cols-3 gap-3 p-4 lg:hidden">
        <x-info-item label="Budget idea" :value="$order->budget_idea ?: '-'" />
        <x-info-item label="Price" :value="$order->price ? number_format($order->price) . ' BDT' : 'Not set yet'" />
        <x-info-item label="Deadline" :value="$order->deadline ? $order->deadline->format('d M Y') : 'Not set yet'" />
    </dl>

    {{-- 2. Progress tracker --}}
    <div class="card mb-6 p-4 sm:p-6">
        <x-order-progress :order="$order" />
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        {{-- min-w-0: lets this column stay as wide as the phone; the payments table scrolls inside its box --}}
        <div class="min-w-0 space-y-6 lg:col-span-2">

            {{-- 3. What happens next, plus the buttons for this status --}}
            <div class="card p-6">
                <h2 class="font-semibold text-gray-900">What happens next</h2>
                <p class="mt-1 text-gray-600">{{ $order->nextStep() }}</p>

                @if ($order->rejection_reason)
                    <div class="mt-4 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800">
                        <strong>Reason:</strong> {{ $order->rejection_reason }}
                    </div>
                @endif

                {{-- Offered: show the payment split and the Accept / Decline buttons --}}
                @if ($order->status == 'Offered')
                    <div class="mt-5 rounded-xl border border-brand-200 bg-white p-5">
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div class="rounded-lg bg-white p-4">
                                <p class="text-xs font-medium uppercase tracking-wide text-gray-400">Pay now (30%)</p>
                                <p class="mt-1 text-xl font-bold text-gray-900">{{ number_format($order->advanceAmount()) }} BDT</p>
                            </div>
                            <div class="rounded-lg bg-white p-4">
                                <p class="text-xs font-medium uppercase tracking-wide text-gray-400">After the preview (70%)</p>
                                <p class="mt-1 text-xl font-bold text-gray-900">{{ number_format($order->finalAmount()) }} BDT</p>
                            </div>
                        </div>
                        <div class="mt-5 grid grid-cols-2 gap-3 sm:flex">
                            <form method="POST" action="{{ route('customer.orders.accept', $order) }}">
                                @csrf
                                <button type="submit" class="btn btn-primary w-full"><x-icon name="check" class="h-4 w-4" /> Accept offer</button>
                            </form>
                            {{-- onsubmit + confirm(): the browser asks "are you sure?" before sending --}}
                            <form method="POST" action="{{ route('customer.orders.decline', $order) }}"
                                  onsubmit="return confirm('Decline this offer? The order will be cancelled.')">
                                @csrf
                                <button type="submit" class="btn btn-outline w-full">Decline</button>
                            </form>
                        </div>
                    </div>
                @endif

                @php
                    // Already paid? Then no Pay button (the server refuses a second payment anyway).
                    $advancePaid = $payments->where('type', 'advance')->where('status', 'Paid')->isNotEmpty();
                    $finalPaid = $payments->where('type', 'final')->where('status', 'Paid')->isNotEmpty();
                @endphp

                @if (($order->status == 'Accepted' && $advancePaid) || ($order->status == 'Preview Approved' && $finalPaid))
                    <div class="mt-5 flex items-center gap-3 rounded-xl border border-green-200 bg-green-50 p-4 text-sm text-green-800">
                        <x-icon name="check-circle" class="h-5 w-5 text-green-600" />
                        Your payment has been received. The order will move to the next step shortly.
                    </div>
                @endif

                {{-- Accepted: pay the 30% advance on the SSLCOMMERZ page (card, bKash, Nagad or internet banking). --}}
                @if ($order->status == 'Accepted' && ! $advancePaid)
                    <div class="mt-5 flex flex-wrap items-center justify-between gap-4 rounded-xl border border-brand-200 bg-white p-5">
                        <div>
                            <p class="text-xs font-medium uppercase tracking-wide text-gray-500">Advance payment (30%)</p>
                            <p class="mt-1 text-2xl font-bold text-gray-900">{{ number_format($order->advanceAmount()) }} BDT</p>
                            <p class="mt-1 text-sm text-gray-500">Card, bKash, Nagad or internet banking on the secure SSLCOMMERZ page.</p>
                        </div>
                        <form method="POST" action="{{ route('customer.orders.pay-advance', $order) }}" class="w-full sm:w-auto">
                            @csrf
                            <button type="submit" class="btn btn-primary btn-lg w-full sm:w-auto">
                                <x-icon name="shield" class="h-5 w-5" /> Pay {{ number_format($order->advanceAmount()) }} BDT
                            </button>
                        </form>
                    </div>
                @endif

                {{-- Preview Approved: pay the remaining 70% on the SSLCOMMERZ page.
                     After this payment the order becomes Fully Paid and the delivery can start. --}}
                @if ($order->status == 'Preview Approved' && ! $finalPaid)
                    <div class="mt-5 flex flex-wrap items-center justify-between gap-4 rounded-xl border border-brand-200 bg-white p-5">
                        <div>
                            <p class="text-xs font-medium uppercase tracking-wide text-gray-500">Final payment (70%)</p>
                            <p class="mt-1 text-2xl font-bold text-gray-900">{{ number_format($order->finalAmount()) }} BDT</p>
                            <p class="mt-1 text-sm text-gray-500">After this payment we deliver your finished website.</p>
                        </div>
                        <form method="POST" action="{{ route('customer.orders.pay-final', $order) }}" class="w-full sm:w-auto">
                            @csrf
                            <button type="submit" class="btn btn-primary btn-lg w-full sm:w-auto">
                                <x-icon name="shield" class="h-5 w-5" /> Pay {{ number_format($order->finalAmount()) }} BDT
                            </button>
                        </form>
                    </div>
                @endif

                {{-- Preview Sent: open the preview page to approve it or ask for changes (plan Day 33) --}}
                @if ($order->status == 'Preview Sent')
                    <div class="mt-5 flex flex-wrap items-center justify-between gap-4 rounded-xl border border-cyan-200 bg-cyan-50 p-5">
                        <p class="text-sm text-cyan-900">Your preview is ready. Please look at it and tell us what you think.</p>
                        <a href="{{ route('customer.orders.preview', $order) }}" class="btn btn-primary w-full sm:w-auto">
                            <x-icon name="globe" class="h-4 w-4" /> Review the preview
                        </a>
                    </div>
                @endif

                {{-- Completed: the delivery (plan Day 35). The link is shown only for a delivered order. --}}
                @if ($order->status == 'Completed' && $order->delivery_link)
                    <div class="mt-5 rounded-xl border border-green-200 bg-green-50 p-5">
                        <p class="text-xs font-medium uppercase tracking-wide text-green-700">Your finished website</p>
                        <a href="{{ $order->delivery_link }}" target="_blank" rel="noopener noreferrer"
                           class="mt-2 inline-flex items-center gap-1.5 break-all text-lg font-bold text-green-800 hover:underline">
                            {{ $order->delivery_link }} <x-icon name="external" class="h-5 w-5" />
                        </a>
                        <p class="mt-2 text-sm text-green-800">Thank you for choosing us!</p>
                    </div>
                @endif
            </div>

            {{-- 4. Requirements --}}
            <div class="card p-6">
                <h2 class="font-semibold text-gray-900">Your requirements</h2>
                {{-- whitespace-pre-line keeps the customer's line breaks --}}
                <p class="mt-2 whitespace-pre-line leading-relaxed text-gray-600">{{ $order->requirementsText() }}</p>
                @if ($order->reference_links)
                    <h3 class="mt-6 text-sm font-semibold text-gray-900">Reference links</h3>
                    <p class="mt-1 whitespace-pre-line break-words text-sm text-gray-600">{{ $order->reference_links }}</p>
                @endif
                <h3 class="mb-3 mt-6 text-sm font-semibold text-gray-900">Attachments</h3>
                <x-attachment-list :attachments="$order->attachments" />
            </div>

            {{-- 5. Payment history --}}
            <div class="card overflow-hidden">
                <h2 class="card-header font-semibold text-gray-900">Payments</h2>

                @if ($payments->isEmpty())
                    <p class="px-6 py-8 text-center text-sm text-gray-500">No payments yet.</p>
                @else
                    {{-- On a phone: one small block per payment (md:hidden). The table is shown from "md" screens up. --}}
                    <ul class="divide-y divide-line md:hidden">
                        @foreach ($payments as $payment)
                            @php
                                $color = 'bg-amber-50 text-amber-700';
                                if ($payment->status == 'Paid') {
                                    $color = 'bg-green-50 text-green-700';
                                }
                                if ($payment->status == 'Failed') {
                                    $color = 'bg-red-50 text-red-700';
                                }
                            @endphp
                            <li class="px-6 py-4">
                                <div class="flex items-center justify-between gap-3">
                                    <p class="font-semibold text-gray-900">{{ number_format($payment->amount) }} BDT
                                        <span class="font-normal capitalize text-gray-500">· {{ $payment->type }}</span></p>
                                    <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $color }}">{{ $payment->status }}</span>
                                </div>
                                <p class="mt-1 break-all text-xs text-gray-400">{{ $payment->created_at->format('d M Y') }} · {{ $payment->transaction_id }}</p>
                            </li>
                        @endforeach
                    </ul>

                    <div class="hidden overflow-x-auto md:block">
                        <table class="w-full min-w-[480px] text-left text-sm">
                            <thead class="border-b border-line bg-tint text-xs uppercase tracking-wide text-gray-500">
                                <tr>
                                    <th class="px-6 py-3 font-medium">Date</th>
                                    <th class="px-6 py-3 font-medium">Type</th>
                                    <th class="px-6 py-3 font-medium">Amount</th>
                                    <th class="px-6 py-3 font-medium">Status</th>
                                    <th class="px-6 py-3 font-medium">Transaction</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line">
                                @foreach ($payments as $payment)
                                    @php
                                        $color = 'bg-amber-50 text-amber-700';
                                        if ($payment->status == 'Paid') {
                                            $color = 'bg-green-50 text-green-700';
                                        }
                                        if ($payment->status == 'Failed') {
                                            $color = 'bg-red-50 text-red-700';
                                        }
                                    @endphp
                                    <tr class="even:bg-soft">
                                        <td class="px-6 py-3">{{ $payment->created_at->format('d M Y') }}</td>
                                        <td class="px-6 py-3 capitalize">{{ $payment->type }}</td>
                                        <td class="px-6 py-3 font-semibold text-gray-900">{{ number_format($payment->amount) }} BDT</td>
                                        <td class="px-6 py-3"><span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $color }}">{{ $payment->status }}</span></td>
                                        <td class="px-6 py-3 font-mono text-xs text-gray-500">{{ $payment->transaction_id }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>

        {{-- 6. Summary on the right (large screens only; phones see the box at the top) --}}
        <div class="card hidden h-fit border-t-4 border-t-sky-500 p-6 lg:block">
            <h2 class="font-semibold text-gray-900">Summary</h2>
            <dl class="mt-5 space-y-5">
                <x-info-item label="Service" :value="$order->service->name" />
                <x-info-item label="Placed on" :value="$order->created_at->format('d M Y')" />
                <x-info-item label="Your budget idea" :value="$order->budget_idea ?: '-'" />
                @if ($order->price)
                    <x-info-item label="Price" :value="number_format($order->price) . ' BDT'" />
                    <x-info-item label="Deadline" :value="$order->deadline->format('d M Y')" />
                @else
                    <x-info-item label="Price" value="Not set yet" />
                    <x-info-item label="Deadline" value="Not set yet" />
                @endif
            </dl>
        </div>
    </div>
@endsection
