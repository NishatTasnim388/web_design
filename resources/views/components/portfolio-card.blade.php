{{--
    One finished project: picture, service, title and a link to the live website.
    Use:  <x-portfolio-card :item="$item" />
--}}
@props(['item', 'accent' => 0])

@php
    // A different label colour for cards next to each other
    $labels = ['bg-blue-100 text-blue-700', 'bg-emerald-100 text-emerald-700', 'bg-pink-100 text-pink-700', 'bg-amber-100 text-amber-800'];
    $label = $labels[$accent % count($labels)];
@endphp

<div class="card group overflow-hidden transition duration-200 hover:-translate-y-1 hover:shadow-xl hover:shadow-gray-900/10">
    <div class="overflow-hidden bg-canvas">
        <img src="{{ asset($item->image) }}" alt="{{ $item->title }}" loading="lazy"
             class="aspect-[16/10] w-full object-cover transition duration-500 group-hover:scale-105">
    </div>
    <div class="p-5 sm:p-6">
        <span class="inline-block rounded-full px-2.5 py-1 text-xs font-semibold {{ $label }}">{{ $item->order->service->name }}</span>
        <h3 class="mt-3 text-lg font-semibold text-gray-900">{{ $item->title }}</h3>
        <p class="mt-1.5 text-sm leading-relaxed text-gray-500">{{ $item->description }}</p>
        @if ($item->live_link)
            <a href="{{ $item->live_link }}" target="_blank" rel="noopener noreferrer"
               class="mt-4 inline-flex items-center gap-1.5 text-sm font-semibold text-brand-600 hover:text-brand-700">
                Visit website <x-icon name="external" class="h-4 w-4" />
            </a>
        @endif
    </div>
</div>
