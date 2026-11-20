{{--
    A number card on a dashboard, e.g. "New orders: 3".
    Use:  <x-stat-card label="New orders" :value="3" icon="inbox" color="amber" />
    color: brand, amber, sky, green
    On a phone the icon sits above the text (2 small cards per row); from "sm" screens up it sits beside it.
--}}
@props(['label', 'value', 'icon', 'color' => 'brand'])

@php
    $colors = [
        'brand' => 'bg-brand-50 text-brand-600',
        'amber' => 'bg-amber-50 text-amber-600',
        'sky' => 'bg-sky-50 text-sky-600',
        'green' => 'bg-green-50 text-green-600',
    ];
@endphp

<div class="card flex flex-col gap-3 p-4 sm:flex-row sm:items-center sm:gap-4 sm:p-5">
    <span class="flex h-10 w-10 items-center justify-center rounded-xl sm:h-12 sm:w-12 {{ $colors[$color] }}">
        <x-icon :name="$icon" class="h-5 w-5 sm:h-6 sm:w-6" />
    </span>
    <div class="min-w-0">
        <p class="text-xs leading-snug text-gray-500 sm:text-sm">{{ $label }}</p>
        <p class="mt-0.5 truncate text-xl font-bold tracking-tight text-gray-900 sm:text-2xl">{{ $value }}</p>
    </div>
</div>
