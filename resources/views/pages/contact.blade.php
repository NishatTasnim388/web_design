{{-- Contact page: GET /contact. The details come from config/company.php. --}}
@extends('layouts.public')

@section('title', 'Contact')

@section('content')
    <x-page-header eyebrow="Contact" title="Get in touch" subtitle="Have a question before you order? Call or email us." />

    @php
        // [icon, label, text, link (or null), icon colour (the same navy for all)]
        $details = [
            ['phone', 'Phone', config('company.phone'), 'tel:' . config('company.phone'), 'from-brand-800 to-ink shadow-brand-900/30'],   // tel: link starts a call on a phone
            ['mail', 'Email', config('company.email'), 'mailto:' . config('company.email'), 'from-brand-800 to-ink shadow-brand-900/30'],  // mailto: link opens the email app
            ['map-pin', 'Address', config('company.address'), null, 'from-brand-800 to-ink shadow-brand-900/30'],
            ['clock', 'Office hours', config('company.hours'), null, 'from-brand-800 to-ink shadow-brand-900/30'],
        ];
    @endphp

    <section class="mx-auto max-w-7xl px-4 py-10 sm:py-16">
        <div class="grid gap-6 lg:grid-cols-5">

            {{-- Company details --}}
            <div class="grid gap-3 sm:grid-cols-2 sm:gap-4 lg:col-span-3">
                @foreach ($details as $detail)
                    {{-- Phone: icon on the left, text on the right. Bigger screens: icon above the text. --}}
                    <div class="card flex items-start gap-4 p-4 sm:block sm:p-6">
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br text-white shadow-lg {{ $detail[4] }}">
                            <x-icon :name="$detail[0]" />
                        </span>
                        <div class="min-w-0">
                            <p class="text-sm text-gray-500 sm:mt-4">{{ $detail[1] }}</p>
                        @if ($detail[3])
                            <a href="{{ $detail[3] }}" class="mt-1 block break-words font-semibold text-gray-900 hover:text-brand-600">{{ $detail[2] }}</a>
                        @else
                            <p class="mt-1 font-semibold text-gray-900">{{ $detail[2] }}</p>
                        @endif
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Call to action. There is no contact form: chat and tickets are out of scope. --}}
            <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-ink via-brand-900 to-brand-800 p-6 text-white sm:p-8 lg:col-span-2">
                <div class="pointer-events-none absolute -right-10 -top-10 h-48 w-48 rounded-full bg-brand-400/20 blur-2xl"></div>
                <span class="relative flex h-11 w-11 items-center justify-center rounded-xl bg-white/15"><x-icon name="sparkles" /></span>
                <h2 class="font-display relative mt-6 text-2xl font-bold">Ready to start?</h2>
                <p class="relative mt-3 leading-relaxed text-brand-100">Create a free account and tell us about the website you need. We reply with a price and a deadline.</p>
                <a href="{{ route('customer.orders.create') }}" class="btn btn-white relative mt-8">Place an Order <x-icon name="arrow-right" class="h-4 w-4" /></a>
            </div>

        </div>
    </section>
@endsection
