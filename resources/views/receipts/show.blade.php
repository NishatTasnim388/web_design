{{--
    Receipt of a paid payment: GET /payments/{id}/receipt (ReceiptController@show)
    A clean page for printing. The buttons are hidden when printing (print:hidden).
--}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <x-head />
</head>
<body class="bg-canvas py-8 font-sans text-gray-700 antialiased print:bg-white print:py-0">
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
                    <p class="text-2xl font-bold uppercase tracking-wide text-brand-700">Receipt</p>
                    <p class="mt-1 text-sm text-gray-500">{{ $number }}</p>
                </div>
            </div>

            <dl class="grid grid-cols-2 gap-6 py-6 text-sm">
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">Received from</dt>
                    <dd class="mt-1 font-semibold text-gray-900">{{ $order->customer->name }}</dd>
                    <dd class="text-gray-500">{{ $order->customer->email }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">Date paid</dt>
                    <dd class="mt-1 font-semibold text-gray-900">{{ $payment->paid_at->format('d M Y, H:i') }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">For</dt>
                    <dd class="mt-1 text-gray-900">Order #{{ $order->id }} · {{ $order->service->name }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">Paid by</dt>
                    <dd class="mt-1 text-gray-900">{{ $payment->methodLabel() }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">Transaction</dt>
                    <dd class="mt-1 break-all font-mono text-xs text-gray-900">{{ $payment->transaction_id }}</dd>
                </div>
            </dl>

            <table class="w-full text-left text-sm">
                <thead class="border-y border-line bg-tint text-xs uppercase tracking-wide text-gray-500">
                    <tr><th class="px-3 py-2 font-medium">Description</th><th class="px-3 py-2 text-right font-medium">Amount</th></tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="px-3 py-3">{{ $payment->type == 'advance' ? 'Advance payment (30%)' : 'Final payment (70%)' }}</td>
                        <td class="px-3 py-3 text-right font-semibold text-gray-900">{{ number_format($payment->amount, 2) }} BDT</td>
                    </tr>
                </tbody>
            </table>

            <dl class="mt-6 space-y-1 text-sm">
                <div class="flex justify-between"><dt class="text-gray-500">Order price</dt><dd>{{ number_format($order->price, 2) }} BDT</dd></div>
                <div class="flex justify-between"><dt class="text-gray-500">Paid so far</dt><dd>{{ number_format($paidTotal, 2) }} BDT</dd></div>
                <div class="flex justify-between border-t border-line pt-2 font-semibold text-gray-900"><dt>Still to pay</dt><dd>{{ number_format(max($order->price - $paidTotal, 0), 2) }} BDT</dd></div>
            </dl>

            <p class="mt-8 text-center text-xs text-gray-400">Thank you. This receipt was made by the computer and needs no signature.</p>
        </div>
    </div>
</body>
</html>
