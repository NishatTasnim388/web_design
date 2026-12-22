{{--
    Invoice of an order: GET /orders/{id}/invoice (ReceiptController@invoice)
    A receipt proves one payment; the invoice shows the whole price, what is paid and what is due.
--}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <x-head />
</head>
<body class="bg-canvas py-8 font-sans text-gray-700 antialiased print:bg-white print:py-0">
    @php $paid = $payments->sum('amount'); @endphp
    <div class="mx-auto max-w-2xl px-4">
        <div class="mb-4 flex justify-between print:hidden">
            <a href="{{ auth()->user()->isAdmin() ? route('admin.orders.show', $order) : route('customer.orders.show', $order) }}" class="btn btn-outline px-3 py-2 text-sm">Back to the order</a>
            <button type="button" onclick="window.print()" class="btn btn-primary px-3 py-2 text-sm">Print or save as PDF</button>
        </div>

        <div class="rounded-2xl border border-line bg-white p-8 shadow-sm print:border-0 print:p-0 print:shadow-none">
            <div class="flex items-start justify-between gap-4 border-b border-line pb-6">
                <div>
                    <p class="text-xl font-extrabold text-gray-900">{{ config('company.name') }}</p>
                    <p class="mt-1 text-sm text-gray-500">{{ config('company.address') }}</p>
                    <p class="text-sm text-gray-500">{{ config('company.phone') }} · {{ config('company.email') }}</p>
                </div>
                <div class="text-right">
                    <p class="text-2xl font-bold uppercase tracking-wide text-brand-700">Invoice</p>
                    <p class="mt-1 text-sm text-gray-500">{{ $number }}</p>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-6 py-6 text-sm">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-gray-400">Bill to</p>
                    <p class="mt-1 font-semibold text-gray-900">{{ $order->customer->name }}</p>
                    <p class="text-gray-500">{{ $order->customer->email }}</p>
                </div>
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-gray-400">Order</p>
                    <p class="mt-1 font-semibold text-gray-900">#{{ $order->id }} · {{ $order->service->name }}</p>
                    <p class="text-gray-500">{{ $order->created_at->format('d M Y') }}{{ $order->deadline ? ' · deadline '.$order->deadline->format('d M Y') : '' }}</p>
                </div>
            </div>

            <table class="w-full text-left text-sm">
                <thead class="border-y border-line bg-tint text-xs uppercase tracking-wide text-gray-500">
                    <tr><th class="px-3 py-2 font-medium">Description</th><th class="px-3 py-2 text-right font-medium">Amount</th></tr>
                </thead>
                <tbody class="divide-y divide-line">
                    <tr><td class="px-3 py-3">{{ $order->service->name }}</td><td class="px-3 py-3 text-right font-semibold text-gray-900">{{ number_format($order->price, 2) }} BDT</td></tr>
                    @foreach ($payments as $payment)
                        <tr><td class="px-3 py-3 text-gray-500">Paid: {{ $payment->type }} · {{ $payment->methodLabel() }} · {{ $payment->paid_at->format('d M Y') }}</td><td class="px-3 py-3 text-right text-gray-500">- {{ number_format($payment->amount, 2) }} BDT</td></tr>
                    @endforeach
                </tbody>
            </table>

            <div class="mt-6 flex justify-between border-t border-line pt-3 text-lg font-bold text-gray-900">
                <span>Amount due</span><span>{{ number_format(max($order->price - $paid, 0), 2) }} BDT</span>
            </div>
        </div>
    </div>
</body>
</html>
