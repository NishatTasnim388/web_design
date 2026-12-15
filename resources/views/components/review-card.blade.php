{{-- One review (stars, comment, name). <x-review-card :review="$review" /> --}}
@props(['review', 'full' => false])
<div {{ $attributes->merge(['class' => 'rounded-2xl border border-line bg-white p-6']) }}>
    <x-stars :rating="$review->rating" class="text-lg" />
    @if ($review->comment)
        <p class="mt-3 whitespace-pre-line text-sm leading-relaxed text-gray-700">{{ $review->comment }}</p>
    @endif
    <p class="mt-4 text-sm font-semibold text-gray-900">
        {{ $full ? $review->author->name : $review->publicName() }}
        <span class="font-normal text-gray-500">· {{ $review->order->service->name }}</span>
    </p>
</div>
