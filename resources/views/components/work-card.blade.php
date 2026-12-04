{{--
    A live website we built (a service with a demo): screenshot, shop name, type and a link.
    Use:  <x-work-card :service="$service" />
    The whole card is one link to the live website (opens in a new tab).
--}}
@props(['service', 'accent' => 0])

@php
    // Each card its own colour: [label, button] (written out so Tailwind finds the classes)
    $palettes = [
        ['bg-pink-100 text-pink-700', 'bg-pink-600 group-hover:bg-pink-700'],
        ['bg-emerald-100 text-emerald-700', 'bg-emerald-600 group-hover:bg-emerald-700'],
        ['bg-blue-100 text-blue-700', 'bg-blue-600 group-hover:bg-blue-700'],
        ['bg-amber-100 text-amber-800', 'bg-orange-500 group-hover:bg-orange-600'],
    ];
    $color = $palettes[$accent % count($palettes)];

    // "https://ecom2.zamanit.com.bd/" -> "ecom2.zamanit.com.bd"
    $domain = parse_url($service->demo_url, PHP_URL_HOST);
@endphp

<a href="{{ $service->demo_url }}" target="_blank" rel="noopener noreferrer"
   class="card group block min-w-0 overflow-hidden transition duration-200 hover:-translate-y-1 hover:border-brand-300 hover:shadow-xl hover:shadow-brand-900/10">

    {{-- A small browser bar above the screenshot, so it reads as a real website --}}
    <div class="flex items-center gap-1.5 border-b border-line bg-canvas px-3 py-2">
        <span class="h-2.5 w-2.5 rounded-full bg-red-400"></span>
        <span class="h-2.5 w-2.5 rounded-full bg-amber-400"></span>
        <span class="h-2.5 w-2.5 rounded-full bg-green-400"></span>
        <span class="ml-2 min-w-0 flex-1 truncate rounded-md bg-white px-2 py-0.5 text-[11px] text-gray-500">{{ $domain }}</span>
    </div>

    <div class="overflow-hidden bg-canvas">
        @if ($service->demo_image)
            <img src="{{ asset($service->demo_image) }}" alt="{{ $service->demo_name }} home page" loading="lazy"
                 class="aspect-[16/10] w-full object-cover object-top transition duration-500 group-hover:scale-105">
        @else
            <div class="flex aspect-[16/10] items-center justify-center text-gray-400"><x-icon name="globe" class="h-10 w-10" /></div>
        @endif
    </div>

    <div class="flex items-center justify-between gap-3 p-5">
        <div class="min-w-0">
            <span class="inline-block rounded-full px-2.5 py-1 text-xs font-semibold {{ $color[0] }}">{{ $service->name }}</span>
            <h3 class="mt-2 truncate text-lg font-semibold text-gray-900">{{ $service->demo_name ?: $service->name }}</h3>
        </div>
        <span class="inline-flex shrink-0 items-center gap-1.5 rounded-lg px-3 py-2 text-xs font-semibold text-white shadow-sm transition {{ $color[1] }}">
            Visit live site <x-icon name="external" class="h-3.5 w-3.5" />
        </span>
    </div>
</a>
