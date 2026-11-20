{{--
    A small coloured label for an order status, e.g. "Pending".
    Use:  <x-status-badge :order="$order" />
    The colour comes from Order::STATUS_COLORS (app/Models/Order.php).
--}}
@props(['order'])

<span class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-semibold {{ $order->statusColor() }}">
    <span class="h-1.5 w-1.5 rounded-full bg-current opacity-70"></span>
    {{ $order->status }}
</span>
