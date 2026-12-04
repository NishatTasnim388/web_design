{{-- Services page: GET /services  (PageController@services gives $services) --}}
@extends('layouts.public')

@section('title', 'Services')

@section('content')
    <x-page-header
        eyebrow="Services"
        title="Our Services"
        subtitle="Pick a service and place an order. We will review it and send you a price and a deadline." />

    <section class="mx-auto max-w-6xl px-4 py-10 sm:py-16">
        @if ($services->isEmpty())
            <p class="py-8 text-center text-gray-500">No services are available right now.</p>
        @else
            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($services as $service)
                    <x-service-card :service="$service" :accent="$loop->index" />
                @endforeach
            </div>
        @endif

        <div class="card mt-8 flex flex-col items-center justify-between gap-4 p-6 text-center sm:mt-12 sm:p-8 md:flex-row md:text-left">
            <div>
                <h2 class="text-lg font-semibold text-gray-900">Not sure which one you need?</h2>
                <p class="mt-1 text-gray-500">Describe your idea in the order form. We will suggest the right service in our offer.</p>
            </div>
            <a href="{{ route('customer.orders.create') }}" class="btn btn-primary shrink-0">Place an Order <x-icon name="arrow-right" class="h-4 w-4" /></a>
        </div>
    </section>
@endsection
