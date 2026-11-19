{{-- Services page: GET /services  (PageController@services gives $services) --}}
@extends('layouts.public')

@section('title', 'Services')

@section('content')
    <section class="mx-auto max-w-6xl px-4 py-12">
        <x-section-title
            title="Our Services"
            subtitle="Pick a service and place an order. We will review it and send you a price and a deadline." />

        @if ($services->isEmpty())
            <p class="py-8 text-center text-gray-500">No services are available right now.</p>
        @else
            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($services as $service)
                    <x-service-card :service="$service" />
                @endforeach
            </div>
        @endif
    </section>
@endsection
