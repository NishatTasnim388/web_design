{{--
    One service on the Services page: icon and name, a short text, "What you get" (Service::features())
    and the order link. No screenshot here: the pictures of our work are on the Portfolio page.
    Use:  <x-service-tile :service="$service" :tone="$number" />   (tone = card number, picks the colour)
    The whole card links to the order form. A service with a live demo also links to "See an example".
--}}
@props(['service', 'tone' => 0])

@php
    // Pick an icon from words in the service name (any other service gets the globe)
    $name = strtolower($service->name);
    $icon = match (true) {
        str_contains($name, 'fashion') || str_contains($name, 'clothing') => 'bag',
        str_contains($name, 'electronic') || str_contains($name, 'cctv') => 'device',
        str_contains($name, 'commerce') || str_contains($name, 'shop') => 'cart',
        str_contains($name, 'business') || str_contains($name, 'company') || str_contains($name, 'estate') => 'building',
        str_contains($name, 'portfolio') => 'user',
        str_contains($name, 'event') || str_contains($name, 'venue') => 'calendar',
        str_contains($name, 'redesign') => 'sparkles',
        default => 'globe',
    };
    $tone = \App\Support\Tones::get((int) $tone);
@endphp

<div class="group relative flex flex-col rounded-2xl border border-t-4 border-line {{ $tone['bar'] }} bg-white p-6 shadow-sm transition duration-200 hover:-translate-y-0.5 hover:shadow-xl hover:shadow-brand-900/10">
    <div class="flex items-center gap-3">
        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl ring-1 transition {{ $tone['icon'] }} {{ $tone['hover'] }}">
            <x-icon :name="$icon" class="h-5 w-5" />
        </span>
        <h3 class="text-lg font-semibold leading-snug text-gray-900">{{ $service->name }}</h3>
    </div>

    <p class="mt-3 text-sm leading-relaxed text-gray-500">{{ $service->description }}</p>

    <div class="mt-5 flex-1 rounded-xl p-4 {{ $tone['soft'] }}">
        <p class="mb-2.5 text-xs font-semibold uppercase tracking-wide {{ $tone['text'] }}">What you get</p>
        <ul class="space-y-2">
            @foreach ($service->features() as $feature)
                <li class="flex items-start gap-2 text-sm text-gray-700">
                    <x-icon name="check-circle" class="mt-0.5 h-4 w-4 shrink-0 {{ $tone['text'] }}" /> {{ $feature }}
                </li>
            @endforeach
        </ul>
    </div>

    <div class="mt-5 flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('customer.orders.create', ['service' => $service->id]) }}"
           class="btn btn-primary px-4 py-2 text-sm after:absolute after:inset-0">
            Order this website <x-icon name="arrow-right" class="h-4 w-4 transition group-hover:translate-x-1" />
        </a>
        {{-- An example we built: opens the live website (the full list is on the Portfolio page) --}}
        @if ($service->demo_url)
            <a href="{{ $service->demo_url }}" target="_blank" rel="noopener noreferrer"
               class="relative z-10 inline-flex items-center gap-1 text-sm font-semibold text-gray-600 hover:text-brand-700">
                See an example: {{ $service->demo_name }} <x-icon name="external" class="h-3.5 w-3.5" />
            </a>
        @endif
    </div>
</div>
