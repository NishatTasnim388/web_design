{{--
    Place Order page: GET /customer/orders/new  (requirement 6.3)
    OrderController@create gives $services and $chosenServiceId (from "?service=2").
    The rules are in app/Http/Requests/Customer/StoreOrderRequest.php
--}}
@extends('layouts.dashboard')

@section('title', 'Place an Order')

@section('content')
    <div class="mx-auto max-w-2xl">
        <h1 class="mb-1 text-2xl font-bold text-gray-800">Place an Order</h1>
        <p class="mb-6 text-gray-600">Tell us about the website you need. We will reply with a price and deadline.</p>

        @if ($services->isEmpty())
            <p class="py-8 text-center text-gray-500">No services are available right now.</p>
        @else
            <div class="rounded-lg bg-white p-6 shadow-sm">
                <form method="POST" action="{{ route('customer.orders.store') }}" novalidate>
                    @csrf

                    {{-- Service dropdown. old('service_id') keeps the choice after an error;
                         otherwise the service from "?service=2" is chosen. --}}
                    @php
                        $selected = old('service_id', $chosenServiceId);
                    @endphp
                    <div class="mb-4">
                        <label for="service_id" class="mb-1 block text-sm font-medium text-gray-700">Service</label>
                        <select id="service_id" name="service_id"
                            class="w-full rounded-md border bg-white px-3 py-2 outline-none focus:ring-2 focus:ring-blue-500 {{ $errors->has('service_id') ? 'border-red-500' : 'border-gray-300' }}">
                            <option value="">-- Choose a service --</option>
                            @foreach ($services as $service)
                                <option value="{{ $service->id }}" @selected($selected == $service->id)>{{ $service->name }}</option>
                            @endforeach
                        </select>
                        @error('service_id')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <x-form-textarea label="Project requirements" name="requirements" rows="6"
                        hint="What is the website for? Which pages and features do you need (for example online payment, delivery, number of products)?" />

                    <x-form-textarea label="Reference links (optional)" name="reference_links" rows="2"
                        hint="Websites you like, one per line." />

                    <x-form-input label="Budget idea (optional)" name="budget_idea" placeholder="e.g. 20,000 - 30,000 BDT" />

                    <button type="submit" class="w-full rounded-md bg-blue-600 py-2.5 font-semibold text-white hover:bg-blue-700">
                        Place Order
                    </button>
                </form>
            </div>
        @endif
    </div>
@endsection
