{{--
    One service as a white card.
    Use:  <x-service-card :service="$service" />
    "Order this service" opens the Place Order page with this service chosen.
    A visitor who is not logged in is sent to Login first, then comes back here.
--}}
@props(['service'])

@php
    // Pick an icon from words in the service name (any other service gets the globe)
    $icon = 'globe';
    $name = strtolower($service->name);
    if (str_contains($name, 'business') || str_contains($name, 'company')) {
        $icon = 'building';
    }
    if (str_contains($name, 'commerce') || str_contains($name, 'shop')) {
        $icon = 'cart';
    }
    if (str_contains($name, 'portfolio') || str_contains($name, 'personal')) {
        $icon = 'user';
    }
    if (str_contains($name, 'redesign')) {
        $icon = 'sparkles';
    }
@endphp

<div class="card group flex flex-col p-5 transition sm:p-7 duration-200 hover:-translate-y-1 hover:border-brand-200 hover:shadow-xl hover:shadow-brand-600/10">
    <span class="mb-4 flex h-11 w-11 items-center justify-center rounded-xl sm:mb-5 sm:h-12 sm:w-12 bg-brand-50 text-brand-600 transition group-hover:bg-brand-600 group-hover:text-white">
        <x-icon :name="$icon" class="h-6 w-6" />
    </span>
    <h3 class="text-lg font-semibold text-gray-900">{{ $service->name }}</h3>
    <p class="mb-5 mt-2 flex-1 text-sm leading-relaxed text-gray-500 sm:mb-6 sm:text-base">{{ $service->description }}</p>
    <a href="{{ route('customer.orders.create', ['service' => $service->id]) }}"
       class="inline-flex items-center gap-1.5 text-sm font-semibold text-brand-600 hover:text-brand-700">
        Order this service <x-icon name="arrow-right" class="h-4 w-4 transition group-hover:translate-x-1" />
    </a>
</div>
