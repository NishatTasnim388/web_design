{{--
    The live websites we built, group by group (Online shops, Food ordering, Events and services).
    Use:  <x-live-websites :featured="$featured" />
    $featured = services that have a demo_url. demo_category is the group heading.
--}}
@props(['featured'])

@php
    // groupBy gives ['Online shops' => [services...], 'Food ordering' => [...]]
    $groups = $featured->groupBy(function ($service) {
        return $service->demo_category ?: 'More work';
    });
    $number = 0; // so every card gets its own colour
@endphp

@foreach ($groups as $category => $services)
    <h3 class="mb-4 mt-10 flex items-center gap-2 text-lg font-semibold text-gray-900 first:mt-0">
        {{ $category }}
        <span class="rounded-full bg-gray-100 px-2 py-0.5 text-xs font-medium text-gray-500">{{ $services->count() }}</span>
    </h3>
    <div class="grid gap-6 sm:grid-cols-2"> {{-- two cards in a row, so the screenshots are big and clear --}}
        @foreach ($services as $service)
            <x-work-card :service="$service" :accent="$number" />
            @php $number++; @endphp
        @endforeach
    </div>
@endforeach
