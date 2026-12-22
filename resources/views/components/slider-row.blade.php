{{--
    One category on the Portfolio page: a coloured heading and its cards in a row that slides left and right.
    Use:  <x-slider-row id="online-shops" icon="cart" title="Online shops" :count="5" :tone="$tone"> cards... </x-slider-row>
    Each card inside needs the class "slide" (it sets the card width: 1 on a phone, 2 on a tablet, 3 on a computer).
    The arrow buttons are worked by the "Portfolio sliders" code in resources/js/app.js.
--}}
@props(['title', 'icon', 'count' => null, 'subtitle' => null, 'tone'])

<div {{ $attributes->merge(['class' => 'scroll-mt-24']) }} data-slider>
    <div class="mb-5 flex items-end justify-between gap-4">
        <div class="flex items-center gap-3">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl shadow-md {{ $tone['solid'] }}"><x-icon :name="$icon" class="h-5 w-5" /></span>
            <div class="min-w-0">
                <h2 class="flex items-center gap-2 text-xl font-bold tracking-tight text-gray-900 sm:text-2xl">
                    {{ $title }}
                    @if ($count !== null)
                        <span class="rounded-full px-2.5 py-0.5 text-sm font-semibold ring-1 {{ $tone['icon'] }}">{{ $count }}</span>
                    @endif
                </h2>
                @if ($subtitle)
                    <p class="text-sm text-gray-500">{{ $subtitle }}</p>
                @endif
            </div>
        </div>
        <div class="flex shrink-0 gap-2" data-slide-buttons>
            <button type="button" data-slide="prev" aria-label="Previous"
                    class="flex h-10 w-10 items-center justify-center rounded-full border border-line bg-white text-gray-700 shadow-sm transition hover:border-transparent disabled:cursor-default disabled:opacity-35 {{ $tone['hover'] }} group">
                <x-icon name="arrow-left" class="h-4 w-4" />
            </button>
            <button type="button" data-slide="next" aria-label="Next"
                    class="flex h-10 w-10 items-center justify-center rounded-full text-white shadow-md transition hover:opacity-90 disabled:cursor-default disabled:opacity-35 {{ $tone['solid'] }}">
                <x-icon name="arrow-right" class="h-4 w-4" />
            </button>
        </div>
    </div>

    {{-- The row of cards. snap = each card stops neatly at the left edge. The scrollbar is hidden. --}}
    <div data-slider-track
         class="-mx-4 flex snap-x snap-mandatory gap-5 overflow-x-auto scroll-px-4 px-4 pb-4 pt-1 [scrollbar-width:none] sm:mx-0 sm:scroll-px-0 sm:px-0 [&::-webkit-scrollbar]:hidden">
        {{ $slot }}
    </div>
</div>
