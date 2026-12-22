{{--
    One service as a card (navy icon, thin gold strip on top).
    Use:  <x-service-card :service="$service" :accent="$loop->index" />
    accent is kept so a different colour can be added to the list below later (the list has one style now).
    The whole card is clickable: after:absolute after:inset-0 stretches the "Order this service" link over the card.
    "View live demo" stays above it (relative z-10), so it still opens the demo.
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
        ['from-gold-500 to-gold-300', 'from-brand-800 to-ink shadow-brand-900/30', 'text-brand-700', 'hover:shadow-brand-900/15'],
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
           class="inline-flex items-center gap-1.5 text-sm font-semibold hover:underline after:absolute after:inset-0 {{ $color[2] }}">
            Order this service <x-icon name="arrow-right" class="h-4 w-4 transition group-hover:translate-x-1" />
        </a>
        {{-- A live example website we built for this kind of service (opens in a new tab) --}}
        @if ($service->demo_url)
            <a href="{{ $service->demo_url }}" target="_blank" rel="noopener noreferrer"
               class="relative z-10 inline-flex items-center gap-1.5 text-sm font-semibold text-gray-600 hover:text-gray-900">
                View live demo <x-icon name="external" class="h-4 w-4" />
            </a>
        @endif
    </div>
</div>
