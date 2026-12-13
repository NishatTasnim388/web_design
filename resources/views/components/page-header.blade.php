{{--
    The navy banner at the top of a public page (Services, Portfolio, Contact), in the same style as
    the home page hero.
    Use:  <x-page-header eyebrow="Services" title="Our Services" subtitle="..." />
--}}
@props(['title', 'subtitle' => null, 'eyebrow' => null])

<section class="relative overflow-hidden bg-gradient-to-br from-ink via-brand-900 to-brand-800 text-white">
    {{-- One soft light in the corner --}}
    <div class="pointer-events-none absolute -top-24 right-0 h-72 w-72 rounded-full bg-brand-400/20 blur-3xl"></div>

    <div class="relative mx-auto max-w-7xl px-4 py-12 text-center sm:py-16 md:py-20">
        @if ($eyebrow)
            <p class="mb-3 flex items-center justify-center gap-3 text-xs font-semibold uppercase tracking-[0.2em] text-gold-300 sm:mb-4">
                <span class="h-px w-8 bg-gold-400"></span> {{ $eyebrow }} <span class="h-px w-8 bg-gold-400"></span>
            </p>
        @endif
        <h1 class="font-display text-3xl font-bold tracking-tight sm:text-4xl md:text-5xl">{{ $title }}</h1>
        @if ($subtitle)
            <p class="mx-auto mt-3 max-w-2xl text-base leading-relaxed text-blue-100 sm:mt-4 sm:text-lg">{{ $subtitle }}</p>
        @endif
    </div>
</section>
