{{--
    The company logo: a small coloured square with the first letter, and the company name.
    Use:  <x-logo />   or, on a dark background,  <x-logo dark />
--}}
@props(['dark' => false])

<a href="{{ route('home') }}" {{ $attributes->merge(['class' => 'inline-flex items-center gap-2.5']) }}>
    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-gradient-to-br from-brand-500 to-violet-600 text-base font-extrabold text-white shadow-md shadow-brand-600/30">
        {{ substr(config('company.name'), 0, 1) }}
    </span>
    <span class="text-lg font-bold tracking-tight {{ $dark ? 'text-white' : 'text-gray-900' }}">{{ config('company.name') }}</span>
</a>
