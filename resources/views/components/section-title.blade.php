{{--
    Heading + a short line of text at the top of a page section.
    Use:  <x-section-title title="Our Services" subtitle="Choose the kind of website you need." />
--}}
@props(['title', 'subtitle' => null])

<div class="mb-8 text-center">
    <h2 class="text-2xl font-bold text-gray-800 md:text-3xl">{{ $title }}</h2>
    @if ($subtitle)
        <p class="mx-auto mt-2 max-w-2xl text-gray-600">{{ $subtitle }}</p>
    @endif
</div>
