{{--
    A live website we built (a service with a demo): screenshot, name, kind of website and its address.
    Use:  <x-work-card :service="$service" />   or with a colour:  :tone="App\Support\Tones::get(2)"
    The whole card is one link to the live website (opens in a new tab).
--}}
@props(['service', 'accent' => 0, 'tone' => null])

@php
    // "https://ecom2.zamanit.com.bd/" -> "ecom2.zamanit.com.bd"
    $domain = parse_url($service->demo_url, PHP_URL_HOST);
    $tone = $tone ?? \App\Support\Tones::get(0);
@endphp

<a href="{{ $service->demo_url }}" target="_blank" rel="noopener noreferrer"
   {{ $attributes->merge(['class' => 'group block min-w-0 overflow-hidden rounded-2xl border border-t-4 border-line '.$tone['bar'].' bg-white shadow-sm transition duration-200 hover:-translate-y-0.5 hover:shadow-xl hover:shadow-brand-900/10']) }}>

    <div class="overflow-hidden border-b border-line bg-canvas">
        @if ($service->demo_image)
            <img src="{{ asset($service->demo_image) }}" alt="{{ $service->demo_name }} home page" loading="lazy"
                 class="aspect-[16/10] w-full object-cover object-top transition duration-500 group-hover:scale-[1.03]">
        @else
            <div class="flex aspect-[16/10] items-center justify-center text-gray-400"><x-icon name="globe" class="h-10 w-10" /></div>
        @endif
    </div>

    <div class="p-5">
        <p class="text-xs font-semibold uppercase tracking-wide {{ $tone['text'] }}">{{ $service->name }}</p>
        <h3 class="mt-1.5 truncate text-lg font-semibold text-gray-900">{{ $service->demo_name ?: $service->name }}</h3>
        <p class="mt-3 flex items-center justify-between gap-3 text-sm text-gray-500">
            <span class="truncate">{{ $domain }}</span>
            <span class="inline-flex shrink-0 items-center gap-1 rounded-full px-3 py-1 font-semibold {{ $tone['soft'] }} {{ $tone['text'] }}">Visit site <x-icon name="external" class="h-3.5 w-3.5" /></span>
        </p>
    </div>
</a>
