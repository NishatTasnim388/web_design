{{--
    Heading + a short line of text at the top of a page section.
    Use:  <x-section-title eyebrow="Services" title="Our Services" subtitle="Choose the kind of website you need." />
    "eyebrow" is the small gold word above the heading (optional). The heading uses the serif font (font-display).
--}}
@props(['title', 'subtitle' => null, 'eyebrow' => null])

<div class="mx-auto mb-8 max-w-2xl text-center sm:mb-12">
    @if ($eyebrow)
        <p class="mb-3 flex items-center justify-center gap-3 text-xs font-semibold uppercase tracking-[0.2em] text-gold-600 sm:mb-4">
            <span class="h-px w-8 bg-gold-500"></span> {{ $eyebrow }} <span class="h-px w-8 bg-gold-500"></span>
        </p>
    @endif
    <h2 class="font-display text-2xl font-bold tracking-tight text-ink sm:text-3xl md:text-4xl">{{ $title }}</h2>
    @if ($subtitle)
        <p class="mt-3 text-base leading-relaxed text-gray-500 sm:mt-4 sm:text-lg">{{ $subtitle }}</p>
    @endif
</div>
