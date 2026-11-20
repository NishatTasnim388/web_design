{{--
    One service as a white card.
    Use:  <x-service-card :service="$service" />
    "Order this service" opens the Place Order page with this service chosen.
    A visitor who is not logged in is sent to Login first, then comes back here.
--}}
@props(['service'])

<div class="flex flex-col rounded-lg bg-white p-6 shadow-sm">
    <h3 class="mb-2 text-lg font-semibold text-gray-800">{{ $service->name }}</h3>
    <p class="mb-4 flex-1 text-gray-600">{{ $service->description }}</p>
    <a href="{{ route('customer.orders.create', ['service' => $service->id]) }}"
       class="inline-block rounded-md border border-blue-600 bg-white px-5 py-2.5 text-center font-semibold text-blue-600 hover:bg-blue-50">
        Order this service
    </a>
</div>
