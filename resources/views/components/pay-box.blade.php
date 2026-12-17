{{--
    The box where the customer chooses how to pay one step of an order.
    Use:  <x-pay-box :order="$order" type="advance" />   (or type="final")

    Three ways, each is a button that sends "method" to the same route (Customer\PaymentController):
      bkash = the bKash sandbox page
      demo  = our own labelled demo page, no money (only when PAYMENT_DEMO=true in .env)
      cash  = the customer pays by hand, the admin confirms it
--}}
@props(['order', 'type'])

@php
    $isAdvance = $type == 'advance';
    $title = $isAdvance ? 'Advance payment (30%)' : 'Final payment (70%)';
    $amount = $isAdvance ? $order->advanceAmount() : $order->finalAmount();
    $route = $isAdvance ? route('customer.orders.pay-advance', $order) : route('customer.orders.pay-final', $order);
    $help = $isAdvance ? 'Choose how you want to pay. Work starts after this payment.' : 'Choose how you want to pay. After this payment we deliver your finished website.';
    // Did the customer already choose "cash" for this step? Then we wait for the admin.
    $cashWaiting = $order->payments()->where('type', $type)->where('status', 'Pending')->where('method', 'cash')->exists();
@endphp

<div class="mt-5 rounded-xl border border-brand-200 bg-white p-5">
    <p class="text-xs font-medium uppercase tracking-wide text-gray-500">{{ $title }}</p>
    <p class="mt-1 text-2xl font-bold text-gray-900">{{ number_format($amount) }} BDT</p>
    <p class="mt-1 text-sm text-gray-500">{{ $help }}</p>

    @if ($cashWaiting)
        <div class="mt-4 flex items-start gap-3 rounded-xl border border-amber-300 bg-amber-50 p-4 text-sm text-amber-900">
            <x-icon name="clock" class="mt-0.5 h-5 w-5 shrink-0" />
            <p>You chose to pay by hand. Please give <strong>{{ number_format($amount) }} BDT</strong> to our office. We will confirm it here as soon as we receive it. You can still pay another way below.</p>
        </div>
    @endif

    <form method="POST" action="{{ $route }}" class="mt-4 flex flex-col gap-3 sm:flex-row sm:flex-wrap">
        @csrf
        <button type="submit" name="method" value="bkash" class="btn btn-primary btn-lg w-full sm:w-auto">
            <x-icon name="shield" class="h-5 w-5" /> Pay {{ number_format($amount) }} BDT with bKash
        </button>

        @if (config('services.demo_payment'))
            <button type="submit" name="method" value="demo" class="btn btn-secondary btn-lg w-full sm:w-auto">
                Demo payment <span class="text-xs font-normal text-gray-500">(no real money)</span>
            </button>
        @endif

        <button type="submit" name="method" value="cash" class="btn btn-secondary btn-lg w-full sm:w-auto">
            Pay by hand (cash)
        </button>
    </form>
</div>
