{{--
    A number card on a dashboard, e.g. "New orders: 3". The whole card is softly coloured.
    Use:  <x-stat-card label="New orders" :value="3" icon="inbox" color="amber" />
    color: brand, amber, sky, green
    On a phone the icon sits above the text (2 small cards per row); from "sm" screens up it sits beside it.
--}}
@props(['label', 'value', 'icon', 'color' => 'brand'])

@php
    // [card background + border, icon tile, number colour] (written out so Tailwind finds the classes)
    $colors = [
        'brand' => ['from-blue-100 via-blue-50 to-white border-blue-200', 'from-blue-500 to-blue-700 shadow-blue-600/30', 'text-blue-900'],
        'amber' => ['from-amber-100 via-orange-50 to-white border-amber-200', 'from-amber-400 to-orange-500 shadow-orange-500/30', 'text-orange-900'],
        'sky' => ['from-sky-100 via-cyan-50 to-white border-sky-200', 'from-sky-400 to-cyan-600 shadow-cyan-600/30', 'text-cyan-900'],
        'green' => ['from-emerald-100 via-emerald-50 to-white border-emerald-200', 'from-emerald-400 to-teal-600 shadow-emerald-600/30', 'text-emerald-900'],
    ];
    $c = $colors[$color];
@endphp

<div class="flex flex-col gap-3 rounded-2xl border bg-gradient-to-br p-4 shadow-sm sm:flex-row sm:items-center sm:gap-4 sm:p-5 {{ $c[0] }}">
    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br text-white shadow-md sm:h-12 sm:w-12 {{ $c[1] }}">
        <x-icon :name="$icon" class="h-5 w-5 sm:h-6 sm:w-6" />
    </span>
    <div class="min-w-0">
        <p class="text-xs font-medium leading-snug text-gray-600 sm:text-sm">{{ $label }}</p>
        <p class="mt-0.5 truncate text-xl font-bold tracking-tight sm:text-2xl {{ $c[2] }}">{{ $value }}</p>
    </div>
</div>
