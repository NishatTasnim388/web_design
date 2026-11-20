{{--
    One finished project: picture, service, title and a link to the live website.
    Use:  <x-portfolio-card :item="$item" />
--}}
@props(['item'])

<div class="overflow-hidden rounded-lg bg-white shadow-sm">
    <img src="{{ asset($item->image) }}" alt="{{ $item->title }}" loading="lazy"
         class="aspect-[16/10] w-full bg-gray-200 object-cover">
    <div class="p-5">
        <p class="text-xs font-semibold uppercase text-blue-600">{{ $item->order->service->name }}</p>
        <h3 class="mt-1 text-lg font-semibold text-gray-800">{{ $item->title }}</h3>
        <p class="mt-1 text-sm text-gray-600">{{ $item->description }}</p>
        @if ($item->live_link)
            <a href="{{ $item->live_link }}" target="_blank" rel="noopener noreferrer"
               class="mt-3 inline-block text-sm font-semibold text-blue-600 hover:underline">
                Visit website →
            </a>
        @endif
    </div>
</div>
