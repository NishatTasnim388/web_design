{{--
    One service as a card: white card, a small blue icon, name, text and two links.
    Use:  <x-service-card :service="$service" :accent="$loop->index" />
    accent = the card number: it picks the card colour (App\Support\Tones).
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
    $tone = \App\Support\Tones::get((int) $accent);
@endphp

<div class="group relative flex flex-col rounded-2xl border border-t-4 border-line {{ $tone['bar'] }} bg-white p-6 shadow-sm transition duration-200 hover:-translate-y-0.5 hover:shadow-xl hover:shadow-brand-900/10 sm:p-7">
    {{-- Icon and name on one line --}}
    <div class="flex items-center gap-3">
        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl ring-1 transition {{ $tone['icon'] }} {{ $tone['hover'] }}">
            <x-icon :name="$icon" class="h-5 w-5" />
        </span>
        <h3 class="text-lg font-semibold leading-snug text-gray-900">{{ $service->name }}</h3>
    </div>
    <p class="mb-5 mt-3 flex-1 text-sm leading-relaxed text-gray-500 sm:mb-6 sm:text-base">{{ $service->description }}</p>
    <div class="flex flex-wrap items-center gap-x-5 gap-y-2">
        <a href="{{ route('customer.orders.create', ['service' => $service->id]) }}"
           class="inline-flex items-center gap-1.5 text-sm font-semibold hover:underline after:absolute after:inset-0 {{ $tone['text'] }}">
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
