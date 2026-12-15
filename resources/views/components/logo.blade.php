{{--
    The company logo: the "W" mark (an image) and the company name written as text, so the name is always spelled right.
    The "Co." is gold. The small line under the name is the company tagline words.
    Use:  <x-logo />   or, on a dark background,  <x-logo dark />   (the mark then sits on a small white tile)
--}}
@props(['dark' => false])

@php
    $name = config('company.name');                    // "WebDesign Co."
    $main = trim(str_replace('Co.', '', $name));       // "WebDesign"
@endphp

<a href="{{ route('home') }}" {{ $attributes->merge(['class' => 'inline-flex items-center gap-2.5']) }}>
    <span class="flex shrink-0 items-center {{ $dark ? 'rounded-lg bg-white px-1.5 py-1' : '' }}">
        <img src="{{ asset('images/logo-mark.png') }}" alt="" class="{{ $dark ? 'h-8' : 'h-9 sm:h-11' }} w-auto">
    </span>
    <span class="whitespace-nowrap leading-none">
        <span class="block text-lg font-extrabold tracking-tight {{ $dark ? 'text-white' : 'text-ink' }}">{{ $main }} <span class="text-gold-500">Co.</span></span>
        <span class="mt-1 hidden text-[0.55rem] font-semibold uppercase tracking-[0.2em] sm:block {{ $dark ? 'text-blue-200' : 'text-gray-500' }}">Design · Develop · Grow</span>
    </span>
</a>
