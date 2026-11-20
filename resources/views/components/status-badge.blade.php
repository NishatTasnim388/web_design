{{--
    A small coloured label for an order status, e.g. "Pending".
    Use:  <x-status-badge :order="$order" />
    The colour comes from Order::STATUS_COLORS (app/Models/Order.php).
--}}
@props(['order'])

<span class="inline-block rounded-full px-3 py-1 text-xs font-semibold {{ $order->statusColor() }}">{{ $order->status }}</span>
