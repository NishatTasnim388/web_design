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

    <section class="mx-auto max-w-7xl px-4 py-8 sm:py-12">
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-5">

            {{-- Company details --}}
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 sm:gap-4 lg:col-span-3">
                @foreach ($details as $detail)
                    @php $tone = \App\Support\Tones::get([0, 4, 1, 3][$loop->index % 4]); @endphp
                    {{-- Icon on the left, text on the right --}}
                    <div class="flex items-start gap-4 rounded-2xl border border-line bg-white p-4 sm:p-5">
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl {{ $tone['solid'] }}">
                            <x-icon :name="$detail[0]" />
                        </span>
                        <div class="min-w-0">
                            <p class="text-sm text-gray-500">{{ $detail[1] }}</p>
                        @if ($detail[3])
                            <a href="{{ $detail[3] }}" class="mt-1 block break-words font-semibold text-gray-900 hover:text-brand-600">{{ $detail[2] }}</a>
                        @else
                            <p class="mt-1 font-semibold text-gray-900">{{ $detail[2] }}</p>
                        @endif
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Call to action --}}
            <div class="relative overflow-hidden rounded-2xl bg-ink p-6 text-white sm:p-8 lg:col-span-2">
                <h2 class="font-display relative text-2xl font-bold">Ready to start?</h2>
                <p class="relative mt-3 leading-relaxed text-brand-100">Create a free account and tell us about the website you need. We reply with a price and a deadline.</p>
                <div class="relative mt-8 flex flex-wrap gap-3">
                    <a href="{{ route('customer.orders.create') }}" class="btn btn-white">Place an Order <x-icon name="arrow-right" class="h-4 w-4" /></a>
                    {{-- wa.me opens a WhatsApp chat with our number (config/company.php) --}}
                    <a href="https://wa.me/{{ config('company.whatsapp') }}" target="_blank" rel="noopener noreferrer" class="btn bg-[#25D366] text-white hover:bg-[#1ebe5b]"><x-whatsapp-icon class="h-5 w-5" /> Chat on WhatsApp</a>
                </div>
            </div>

        </div>

        {{-- Contact form: POST /contact (ContactController@store). The message is saved and the admin reads it in "Messages". --}}
        <div id="message" class="card mt-6 p-6 sm:p-8">
            <h2 class="font-display text-2xl font-bold text-gray-900">Send us a message</h2>
            <p class="mt-1 text-sm text-gray-500">Write your question and we will reply by email or phone.</p>

            @if (session('success'))
                <div class="mt-5 flex items-start gap-3 rounded-xl border border-green-200 bg-green-50 p-4 text-sm text-green-800">
                    <x-icon name="check-circle" class="mt-0.5 h-5 w-5 shrink-0" />
                    <p>{{ session('success') }}</p>
                </div>
            @endif

            <form method="POST" action="{{ route('contact.store') }}" class="mt-6">
                @csrf
                {{-- Hidden trap for spam robots: people never see it, so it must stay empty --}}
                <div class="hidden" aria-hidden="true">
                    <input type="text" name="website" tabindex="-1" autocomplete="off">
                </div>

                <div class="grid gap-x-5 sm:grid-cols-2">
                    <x-form-input label="Your name" name="name" placeholder="Rahim Uddin" />
                    <x-form-input label="Email" name="email" type="email" placeholder="you@example.com" />
                </div>
                <x-form-input label="Phone (optional)" name="phone" placeholder="01712345678" />
                <x-form-textarea label="Message" name="message" rows="5" />

                <button type="submit" class="btn btn-primary">Send message <x-icon name="arrow-right" class="h-4 w-4" /></button>
            </form>
        </div>
    </section>
@endsection
