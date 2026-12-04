{{--
    One service as a card with its own colour.
    Use:  <x-service-card :service="$service" :accent="$loop->index" />
    accent = 0, 1, 2 ... picks the colour from the list below (it repeats after 6), so cards next to
    each other always look different. "Order this service" opens the Place Order page with this service chosen.
--}}
@props(['service', 'accent' => 0])

@php
    // Pick an icon from words in the service name (any other service gets the globe)
    $icon = 'globe';
    $name = strtolower($service->name);
    if (str_contains($name, 'business') || str_contains($name, 'company')) {
        $icon = 'building';
    }
    if (str_contains($name, 'commerce') || str_contains($name, 'shop')) {
        $icon = 'cart';
    }
    if (str_contains($name, 'portfolio') || str_contains($name, 'personal')) {
        $icon = 'user';
    }
    if (str_contains($name, 'redesign') || str_contains($name, 'beauty') || str_contains($name, 'skincare')) {
        $icon = 'sparkles';
    }
    if (str_contains($name, 'fashion') || str_contains($name, 'clothing')) {
        $icon = 'bag';
    }
    if (str_contains($name, 'electronic')) {
        $icon = 'device';
    }

    // The colours, written out in full so Tailwind finds the class names.
    // [top strip, icon tile, link colour, hover shadow]
    $palettes = [
        ['from-blue-500 to-sky-400', 'from-blue-500 to-blue-700 shadow-blue-600/30', 'text-blue-700', 'hover:shadow-blue-600/15'],
        ['from-emerald-400 to-teal-500', 'from-emerald-400 to-teal-600 shadow-emerald-600/30', 'text-emerald-700', 'hover:shadow-emerald-600/15'],
        ['from-amber-400 to-orange-500', 'from-amber-400 to-orange-500 shadow-orange-500/30', 'text-orange-600', 'hover:shadow-orange-500/15'],
        ['from-rose-400 to-pink-500', 'from-rose-400 to-pink-600 shadow-pink-600/30', 'text-pink-600', 'hover:shadow-pink-600/15'],
        ['from-sky-400 to-cyan-500', 'from-sky-400 to-cyan-600 shadow-cyan-600/30', 'text-cyan-700', 'hover:shadow-cyan-600/15'],
        ['from-indigo-400 to-blue-600', 'from-indigo-500 to-blue-700 shadow-indigo-600/30', 'text-indigo-700', 'hover:shadow-indigo-600/15'],
    ];
    $color = $palettes[$accent % count($palettes)];
@endphp

<div class="card group relative flex flex-col overflow-hidden p-5 pt-6 transition duration-200 hover:-translate-y-1 hover:shadow-xl sm:p-7 sm:pt-8 {{ $color[3] }}">
    {{-- Coloured strip along the top --}}
    <span class="absolute inset-x-0 top-0 h-1.5 bg-gradient-to-r {{ $color[0] }}"></span>

    <span class="mb-4 flex h-12 w-12 items-center justify-center rounded-2xl bg-gradient-to-br text-white shadow-lg transition group-hover:scale-110 sm:mb-5 {{ $color[1] }}">
        <x-icon :name="$icon" class="h-6 w-6" />
    </span>
    <h3 class="text-lg font-semibold text-gray-900">{{ $service->name }}</h3>
    <p class="mb-5 mt-2 flex-1 text-sm leading-relaxed text-gray-500 sm:mb-6 sm:text-base">{{ $service->description }}</p>
    <div class="flex flex-wrap items-center gap-x-5 gap-y-2">
        <a href="{{ route('customer.orders.create', ['service' => $service->id]) }}"
           class="inline-flex items-center gap-1.5 text-sm font-semibold hover:underline {{ $color[2] }}">
            Order this service <x-icon name="arrow-right" class="h-4 w-4 transition group-hover:translate-x-1" />
        </a>
        {{-- A live example website we built for this kind of service (opens in a new tab) --}}
        @if ($service->demo_url)
            <a href="{{ $service->demo_url }}" target="_blank" rel="noopener noreferrer"
               class="inline-flex items-center gap-1.5 text-sm font-semibold text-gray-600 hover:text-gray-900">
                View live demo <x-icon name="external" class="h-4 w-4" />
            </a>
        @endif
    </div>
</div>
