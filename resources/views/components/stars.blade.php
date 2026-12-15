{{-- Stars for a rating: <x-stars :rating="4" /> shows ★★★★☆ --}}
@props(['rating'])
<span {{ $attributes->merge(['class' => 'text-amber-500']) }} aria-label="{{ $rating }} out of 5 stars">{{ str_repeat('★', $rating) }}<span class="text-gray-300">{{ str_repeat('★', 5 - $rating) }}</span></span>
