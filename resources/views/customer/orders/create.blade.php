{{--
    Place Order page: GET /customer/orders/new  (requirement 6.3)
    OrderController@create gives $services and $chosenServiceId (from "?service=2").
    The rules are in app/Http/Requests/Customer/StoreOrderRequest.php
--}}
@extends('layouts.dashboard')

@section('title', 'Place an Order')

@section('content')
    <div class="mb-8">
        <h1 class="page-title flex items-center gap-3"><x-page-icon name="plus" color="brand" /> <span class="min-w-0">Place an Order</span></h1>
        <p class="page-subtitle">Tell us about the website you need. We will reply with a price and a deadline.</p>
        <p class="mt-2 text-sm"><a href="{{ route('customer.assistant') }}" class="font-medium text-brand-700 hover:underline">Need help? Ask the AI assistant to prepare this form for you</a> (optional)</p>
    </div>

    @if ($services->isEmpty())
        <p class="card px-6 py-16 text-center text-gray-500">No services are available right now.</p>
    @else
        <div class="grid gap-6 lg:grid-cols-3">
            <div class="card min-w-0 border-t-4 border-t-brand-600 p-6 sm:p-8 lg:col-span-2">
                {{-- enctype="multipart/form-data" is needed so the browser can send files --}}
                <form method="POST" action="{{ route('customer.orders.store') }}" enctype="multipart/form-data" novalidate>
                    @csrf

                    {{-- Set only when the form was filled by the AI assistant: the chat is saved with the order --}}
                    <input type="hidden" name="ai_conversation_id" value="{{ old('ai_conversation_id') }}">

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

                    {{-- One of the two is needed: the text below OR a file in "Attachments" --}}
                    <div class="mb-4 flex items-start gap-3 rounded-xl border border-brand-200 bg-brand-50 p-3 text-sm text-brand-800">
                        <x-icon name="info" class="mt-0.5 h-5 w-5 shrink-0" />
                        <p><strong>Tell us what you need in one of two ways:</strong> write it in the box below, <strong>or</strong> attach a file (PDF, Word or text) with the details. You can also do both.</p>
                    </div>

                    <x-form-textarea label="Project requirements (write here, or attach a file below)" name="requirements" rows="6"
                        hint="What is the website for? Which pages and features do you need (for example online payment, delivery, number of products)?" />

                    <x-form-textarea label="Reference links (optional)" name="reference_links" rows="2"
                        hint="Websites you like, one per line." />

                    {{-- Attachments: up to 5 files (PDF, Word, text, pictures), each up to 10 MB.
                         name="attachments[]" + multiple = the browser sends a list of files. --}}
                    @php
                        $fileError = $errors->first('attachments') ?: $errors->first('attachments.*');
                    @endphp
                    <div class="mb-5">
                        <label for="attachments" class="form-label">Attachments (required if you did not write the requirements above)</label>
                        <p class="-mt-0.5 mb-2 text-xs text-gray-500">A brief with all the details, a logo, sketches or pictures of websites you like. PDF, Word, text or pictures, up to 5 files, 10 MB each.</p>

                        {{-- The drop box: click it, or drag files onto it. app.js turns it green when files are chosen. --}}
                        <label for="attachments" id="attachments-drop"
                               class="flex cursor-pointer flex-col items-center justify-center gap-2 rounded-xl border-2 border-dashed bg-white px-4 py-6 text-center transition hover:border-brand-400 hover:bg-brand-50/40 {{ $fileError ? 'border-red-300 bg-red-50/40' : 'border-gray-300' }}">
                            <span id="attachments-icon" class="flex h-10 w-10 items-center justify-center rounded-full bg-brand-100 text-brand-700"><x-icon name="plus" /></span>
                            <span id="attachments-title" class="text-sm font-semibold text-gray-700">Choose files or drag them here</span>
                            <span id="attachments-names" class="text-xs text-gray-400">No file chosen</span>
                        </label>
                        <input id="attachments" name="attachments[]" type="file" multiple class="sr-only"
                               accept=".pdf,.doc,.docx,.txt,.jpg,.jpeg,.png,.webp">

                        {{-- app.js shows a problem here at once, e.g. "notes.zip: only PDF, Word, text or pictures" --}}
                        <p id="attachments-warning" class="form-error hidden"></p>

                        {{-- app.js lists the chosen files here: type, name, size and a remove button --}}
                        <ul id="attachments-list" class="mt-3 space-y-2"></ul>

                        @if ($fileError)
                            <p class="form-error">{{ $fileError }}</p>
                        @endif
                        {{-- A browser never keeps chosen files after the page reloads with an error --}}
                        @if ($errors->any())
                            <p class="mt-1.5 text-xs text-amber-700">If you had chosen files, please choose them again.</p>
                        @endif
                    </div>

                    <x-form-input label="Budget idea (optional)" name="budget_idea" placeholder="e.g. 20,000 - 30,000 BDT" />

                    <button type="submit" class="btn btn-primary btn-lg w-full">
                        Place Order <x-icon name="arrow-right" class="h-4 w-4" />
                    </button>
                </form>
            </div>

            {{-- What happens after placing the order --}}
            <div class="card h-fit border-t-4 border-t-emerald-500 p-6">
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
                <p class="mt-6 flex items-center gap-2 rounded-lg bg-soft p-3 text-xs text-gray-500">
                    <x-icon name="shield" class="h-4 w-4 text-gray-400" /> Placing an order is free. You pay nothing until you accept the offer.
                </p>
            </div>
        </div>
    @endif
@endsection
