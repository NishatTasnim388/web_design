{{--
    Heading + a short line of text at the top of a page section.
    Use:  <x-section-title eyebrow="Services" title="Our Services" subtitle="Choose the kind of website you need." />
    "eyebrow" is the small coloured word above the heading (optional).
--}}
@props(['title', 'subtitle' => null, 'eyebrow' => null])

<div class="mx-auto mb-8 max-w-2xl text-center sm:mb-12">
    @if ($eyebrow)
        <p class="mb-2 text-xs font-semibold uppercase tracking-wider text-brand-600 sm:mb-3 sm:text-sm">{{ $eyebrow }}</p>
    @endif
    <h2 class="text-2xl font-bold tracking-tight text-gray-900 sm:text-3xl md:text-4xl">{{ $title }}</h2>
    @if ($subtitle)
        <p class="mt-3 text-base leading-relaxed text-gray-500 sm:mt-4 sm:text-lg">{{ $subtitle }}</p>
    @endif
</div>
