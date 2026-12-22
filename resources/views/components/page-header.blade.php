{{--
    The top of a public page (Services, Portfolio, Contact): a navy band like the home page hero,
    with the page title and one line of text in the middle.
    Use:  <x-page-header eyebrow="Services" title="Our Services" subtitle="..." />
    (eyebrow is not shown any more; kept so the pages still pass it)
--}}
@props(['title', 'subtitle' => null, 'eyebrow' => null])

<section class="relative overflow-hidden bg-gradient-to-br from-ink via-brand-900 to-brand-800 text-white">
    {{-- The same very light grid of lines as the home hero --}}
    <div class="pointer-events-none absolute inset-0 bg-[linear-gradient(rgba(255,255,255,0.04)_1px,transparent_1px),linear-gradient(90deg,rgba(255,255,255,0.04)_1px,transparent_1px)] bg-[size:56px_56px]"></div>

    <div class="relative mx-auto max-w-3xl px-4 py-10 text-center sm:py-12">
        <h1 class="font-display text-3xl font-bold tracking-tight sm:text-4xl md:text-5xl">{{ $title }}</h1>
        @if ($subtitle)
            <p class="mx-auto mt-4 max-w-2xl text-base leading-relaxed text-blue-100 sm:text-lg">{{ $subtitle }}</p>
        @endif
    </div>
</section>
