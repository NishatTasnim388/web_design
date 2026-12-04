{{--
    A coloured icon square shown next to a page title in the logged-in area.
    Use:  <h1 class="page-title flex items-center gap-3"><x-page-icon name="inbox" color="amber" /> Orders</h1>
    color: brand, amber, emerald, pink, sky
--}}
@props(['name', 'color' => 'brand'])

@php
    $colors = [
        'brand' => 'from-blue-500 to-blue-700 shadow-blue-600/30',
        'amber' => 'from-amber-400 to-orange-500 shadow-orange-500/30',
        'emerald' => 'from-emerald-400 to-teal-600 shadow-emerald-600/30',
        'pink' => 'from-rose-400 to-pink-600 shadow-pink-600/30',
        'sky' => 'from-sky-400 to-cyan-600 shadow-cyan-600/30',
    ];
@endphp

<span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br text-white shadow-lg {{ $colors[$color] }}">
    <x-icon :name="$name" class="h-5 w-5" />
</span>
