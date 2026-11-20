{{--
    The coloured band at the top of a public page (Services, Portfolio, Contact).
    Use:  <x-page-header eyebrow="Services" title="Our Services" subtitle="..." />
--}}
@props(['title', 'subtitle' => null, 'eyebrow' => null])

<section class="relative overflow-hidden border-b border-gray-200/70 bg-white">
    <div class="pointer-events-none absolute -top-32 right-10 h-72 w-72 rounded-full bg-brand-100/70 blur-3xl"></div>
    <div class="relative mx-auto max-w-6xl px-4 py-10 text-center sm:py-16 md:py-20">
        @if ($eyebrow)
            <p class="mb-2 text-xs font-semibold uppercase tracking-wider text-brand-600 sm:mb-3 sm:text-sm">{{ $eyebrow }}</p>
        @endif
        <h1 class="text-3xl font-extrabold tracking-tight text-gray-900 sm:text-4xl md:text-5xl">{{ $title }}</h1>
        @if ($subtitle)
            <p class="mx-auto mt-3 max-w-2xl text-base leading-relaxed text-gray-500 sm:mt-4 sm:text-lg">{{ $subtitle }}</p>
        @endif
    </div>
</section>
