{{--
    A short activity history of an order, newest first (plan Day 37).
    Use:  <x-activity-history :order="$order" />
    The events come from Order::activityHistory() (app/Models/Order.php).
--}}
@props(['order'])

@php
    $events = $order->activityHistory()->take(15);
@endphp

<div {{ $attributes->merge(['class' => 'card p-5 sm:p-6']) }}>
    <h2 class="font-semibold text-gray-900">Activity history</h2>
    <ul class="mt-4 space-y-3">
        @foreach ($events as $event)
            <li class="flex gap-3 text-sm">
                <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full bg-brand-400"></span>
                <div class="min-w-0">
                    <p class="text-gray-700">{{ $event['text'] }}</p>
                    <p class="text-xs text-gray-400">{{ $event['time']->format('d M Y, H:i') }}</p>
                </div>
            </li>
        @endforeach
    </ul>
</div>
