{{--
    The blue banner at the top of a public page (Services, Portfolio, Contact), in the same style as
    the home page hero, with soft coloured lights in the background.
    Use:  <x-page-header eyebrow="Services" title="Our Services" subtitle="..." />
--}}
@props(['title', 'subtitle' => null, 'eyebrow' => null])

<section class="relative overflow-hidden bg-gradient-to-br from-brand-900 via-brand-700 to-brand-500 text-white">
    <div class="pointer-events-none absolute -top-24 right-0 h-72 w-72 rounded-full bg-sky-300/30 blur-3xl"></div>
    <div class="pointer-events-none absolute -bottom-24 left-10 h-64 w-64 rounded-full bg-pink-400/20 blur-3xl"></div>
    <div class="pointer-events-none absolute bottom-0 right-1/3 h-40 w-40 rounded-full bg-emerald-300/20 blur-3xl"></div>

    <div class="relative mx-auto max-w-6xl px-4 py-12 text-center sm:py-16 md:py-20">
        @if ($eyebrow)
            <p class="mb-3 inline-block rounded-full border border-white/25 bg-white/10 px-3.5 py-1 text-xs font-semibold uppercase tracking-wider text-blue-50 backdrop-blur sm:mb-4">{{ $eyebrow }}</p>
        @endif
        <h1 class="text-3xl font-extrabold tracking-tight sm:text-4xl md:text-5xl">{{ $title }}</h1>
        @if ($subtitle)
            <p class="mx-auto mt-3 max-w-2xl text-base leading-relaxed text-blue-100 sm:mt-4 sm:text-lg">{{ $subtitle }}</p>
        @endif
    </div>
</section>
