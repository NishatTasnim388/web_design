{{--
    Heading + a short line of text at the top of a page section.
    Use:  <x-section-title eyebrow="Services" title="What we build" subtitle="..." />
          <x-section-title ... align="left">  heading on the left, e.g. with a link on the right
    "eyebrow" is the small blue word above the heading (optional). The heading uses the serif font (font-display).
--}}
@props(['title', 'subtitle' => null, 'eyebrow' => null, 'align' => 'center'])

<div {{ $attributes->merge(['class' => $align == 'center' ? 'mx-auto mb-8 max-w-2xl text-center sm:mb-10' : 'mb-6 max-w-2xl sm:mb-8']) }}>
    @if ($eyebrow)
        <p class="mb-2 text-sm font-semibold text-brand-600">{{ $eyebrow }}</p>
    @endif
    <h2 class="font-display text-2xl font-bold tracking-tight text-ink sm:text-3xl md:text-[2.5rem] md:leading-tight">{{ $title }}</h2>
    @if ($subtitle)
        <p class="mt-3 text-base leading-relaxed text-gray-500 sm:text-lg">{{ $subtitle }}</p>
    @endif
</div>
