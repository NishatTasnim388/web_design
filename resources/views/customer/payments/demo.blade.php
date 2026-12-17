{{--
    Demo payment page: GET /customer/payments/{id}/demo (Customer\DemoPaymentController@show)
    A clearly labelled simulation of a payment page: no money moves. $payment and $order come from the controller.
--}}
@extends('layouts.dashboard')

@section('title', 'Demo payment')

@section('content')
    <div class="mx-auto max-w-lg">
        <div class="mb-4 flex items-start gap-3 rounded-xl border-2 border-dashed border-amber-400 bg-amber-50 p-4 text-sm text-amber-900">
            <x-icon name="info" class="mt-0.5 h-5 w-5 shrink-0" />
            <p><strong>DEMO PAYMENT.</strong> This is a simulation for the demonstration. No real money is taken and no bKash account is used.</p>
        </div>

        <div class="card p-6 sm:p-8">
            <p class="text-xs font-medium uppercase tracking-wide text-gray-500">{{ $payment->type == 'advance' ? 'Advance payment (30%)' : 'Final payment (70%)' }}</p>
            <p class="mt-1 text-4xl font-bold text-gray-900">{{ number_format($payment->amount) }} BDT</p>
            <p class="mt-2 text-sm text-gray-500">Order #{{ $order->id }} · {{ $order->service->name }}</p>
            <p class="mt-1 break-all font-mono text-xs text-gray-400">{{ $payment->transaction_id }}</p>

            <form method="POST" action="{{ route('customer.payments.demo.pay', $payment) }}" class="mt-6">
                @csrf
                <button type="submit" class="btn btn-primary btn-lg w-full">Pay {{ number_format($payment->amount) }} BDT (demo)</button>
            </form>
            <form method="POST" action="{{ route('customer.payments.demo.cancel', $payment) }}" class="mt-3">
                @csrf
                <button type="submit" class="btn btn-secondary w-full">Cancel</button>
            </form>
        </div>
    </div>
@endsection
