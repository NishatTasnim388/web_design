{{--
    Place Order page: GET /customer/orders/new  (requirement 6.3)
    OrderController@create gives $services and $chosenServiceId (from "?service=2").
    The rules are in app/Http/Requests/Customer/StoreOrderRequest.php
--}}
@extends('layouts.dashboard')

@section('title', 'Place an Order')

@section('content')
    <div class="mb-8">
        <h1 class="page-title">Place an Order</h1>
        <p class="page-subtitle">Tell us about the website you need. We will reply with a price and a deadline.</p>
    </div>

    @if ($services->isEmpty())
        <p class="card px-6 py-16 text-center text-gray-500">No services are available right now.</p>
    @else
        <div class="grid gap-6 lg:grid-cols-3">
            <div class="card p-6 sm:p-8 lg:col-span-2">
                <form method="POST" action="{{ route('customer.orders.store') }}" novalidate>
                    @csrf

                    {{-- Service dropdown. old('service_id') keeps the choice after an error;
                         otherwise the service from "?service=2" is chosen. --}}
                    @php
                        $selected = old('service_id', $chosenServiceId);
                    @endphp
                    <div class="mb-5">
                        <label for="service_id" class="form-label">Service</label>
                        <select id="service_id" name="service_id"
                            class="form-field {{ $errors->has('service_id') ? 'border-red-400 bg-red-50/40' : 'border-gray-300' }}">
                            <option value="">-- Choose a service --</option>
                            @foreach ($services as $service)
                                <option value="{{ $service->id }}" @selected($selected == $service->id)>{{ $service->name }}</option>
                            @endforeach
                        </select>
                        @error('service_id')
                            <p class="form-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <x-form-textarea label="Project requirements" name="requirements" rows="6"
                        hint="What is the website for? Which pages and features do you need (for example online payment, delivery, number of products)?" />

                    <x-form-textarea label="Reference links (optional)" name="reference_links" rows="2"
                        hint="Websites you like, one per line." />

                    <x-form-input label="Budget idea (optional)" name="budget_idea" placeholder="e.g. 20,000 - 30,000 BDT" />

                    <button type="submit" class="btn btn-primary btn-lg w-full">
                        Place Order <x-icon name="arrow-right" class="h-4 w-4" />
                    </button>
                </form>
            </div>

            {{-- What happens after placing the order --}}
            <div class="card h-fit p-6">
                <h2 class="font-semibold text-gray-900">What happens next?</h2>
                <ol class="mt-5 space-y-5">
                    @foreach ([
                        ['We review your order', 'The admin reads your requirements.'],
                        ['You get an offer', 'A fixed price and a deadline. You can accept or decline.'],
                        ['Pay 30% to start', 'The rest only after you approve the preview.'],
                    ] as $step)
                        <li class="flex gap-3">
                            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-brand-50 text-sm font-bold text-brand-700">{{ $loop->iteration }}</span>
                            <div>
                                <p class="text-sm font-semibold text-gray-900">{{ $step[0] }}</p>
                                <p class="text-sm text-gray-500">{{ $step[1] }}</p>
                            </div>
                        </li>
                    @endforeach
                </ol>
                <p class="mt-6 flex items-center gap-2 rounded-lg bg-gray-50 p-3 text-xs text-gray-500">
                    <x-icon name="shield" class="h-4 w-4 text-gray-400" /> Placing an order is free. You pay nothing until you accept the offer.
                </p>
            </div>
        </div>
    @endif
@endsection
