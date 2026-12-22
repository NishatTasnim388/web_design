{{--
    One finished project: picture, service, title and a link to the live website.
    Use:  <x-portfolio-card :item="$item" />
--}}
@props(['item', 'accent' => 0, 'tone' => null])
@php $tone = $tone ?? \App\Support\Tones::get(0); @endphp


<div {{ $attributes->merge(['class' => 'group overflow-hidden rounded-2xl border border-t-4 border-line '.$tone['bar'].' bg-white shadow-sm transition duration-200 hover:-translate-y-0.5 hover:shadow-xl hover:shadow-brand-900/10']) }}>
    <div class="overflow-hidden border-b border-line bg-canvas">
        <img src="{{ asset($item->image) }}" alt="{{ $item->title }}" loading="lazy"
             class="aspect-[16/10] w-full object-cover transition duration-500 group-hover:scale-[1.03]">
    </div>
    <div class="p-5 sm:p-6">
        <p class="text-xs font-semibold uppercase tracking-wide {{ $tone['text'] }}">{{ $item->order->service->name }}</p>
        <h3 class="mt-1.5 text-lg font-semibold text-gray-900">{{ $item->title }}</h3>
        <p class="mt-1.5 text-sm leading-relaxed text-gray-500">{{ $item->description }}</p>
        @if ($item->live_link)
            <a href="{{ $item->live_link }}" target="_blank" rel="noopener noreferrer"
               class="mt-4 inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-sm font-semibold {{ $tone['soft'] }} {{ $tone['text'] }}">
                Visit website <x-icon name="external" class="h-4 w-4" />
            </a>
        @endif
    </div>
</div>
