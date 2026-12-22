{{-- One review (stars, comment, name). <x-review-card :review="$review" /> --}}
@props(['review', 'full' => false, 'tone' => 0])

@php
    $name = $full ? $review->author->name : $review->publicName();
    $words = explode(' ', $review->author->name);
    $tone = \App\Support\Tones::get((int) $tone);
    $initials = strtoupper(mb_substr($words[0], 0, 1).(isset($words[1]) ? mb_substr($words[1], 0, 1) : ''));
@endphp

<figure {{ $attributes->merge(['class' => 'relative flex flex-col rounded-2xl border border-line bg-white p-6 shadow-sm']) }}>
    {{-- Big coloured quote mark in the corner --}}
    <span class="pointer-events-none absolute right-5 top-2 font-display text-7xl leading-none {{ $tone['text'] }} opacity-20">&ldquo;</span>
    <x-stars :rating="$review->rating" class="text-lg" />
    @if ($review->comment)
        <blockquote class="mt-3 flex-1 whitespace-pre-line text-[15px] leading-relaxed text-gray-700">“{{ $review->comment }}”</blockquote>
    @endif
    <figcaption class="mt-5 flex items-center gap-3 border-t border-line pt-4">
        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full text-sm font-bold {{ $tone['solid'] }}">{{ $initials }}</span>
        <span class="min-w-0">
            <span class="block text-sm font-semibold text-gray-900">{{ $name }}</span>
            <span class="block truncate text-sm text-gray-500">{{ $review->order->service->name }}</span>
        </span>
    </figcaption>
</figure>
