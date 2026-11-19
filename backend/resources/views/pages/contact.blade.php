{{-- Contact page: GET /contact. The details come from config/company.php. --}}
@extends('layouts.public')

@section('title', 'Contact')

@section('content')
    <section class="mx-auto max-w-4xl px-4 py-12">
        <x-section-title title="Contact Us" subtitle="Have a question before you order? Get in touch." />

        <div class="grid gap-6 md:grid-cols-2">

            {{-- Company details --}}
            <div class="rounded-lg bg-white p-6 shadow-sm">
                <h3 class="mb-4 text-lg font-semibold text-gray-800">{{ config('company.name') }}</h3>
                <dl class="space-y-3">
                    <div>
                        <dt class="text-sm text-gray-500">Address</dt>
                        <dd class="font-medium text-gray-800">{{ config('company.address') }}</dd>
                    </div>
                    <div>
                        <dt class="text-sm text-gray-500">Phone</dt>
                        {{-- tel: link: on a phone, tapping it starts a call --}}
                        <dd class="font-medium"><a href="tel:{{ config('company.phone') }}" class="text-blue-600 hover:underline">{{ config('company.phone') }}</a></dd>
                    </div>
                    <div>
                        <dt class="text-sm text-gray-500">Email</dt>
                        {{-- mailto: link: opens the email app --}}
                        <dd class="font-medium"><a href="mailto:{{ config('company.email') }}" class="text-blue-600 hover:underline">{{ config('company.email') }}</a></dd>
                    </div>
                    <div>
                        <dt class="text-sm text-gray-500">Office hours</dt>
                        <dd class="font-medium text-gray-800">{{ config('company.hours') }}</dd>
                    </div>
                </dl>
            </div>

            {{-- Call to action --}}
            <div class="flex flex-col justify-center rounded-lg bg-white p-6 text-center shadow-sm">
                <h3 class="text-lg font-semibold text-gray-800">Ready to start?</h3>
                <p class="mb-5 mt-2 text-gray-600">Create a free account and tell us about the website you need.</p>
                <a href="{{ route('customer.orders.create') }}" class="inline-block rounded-md bg-blue-600 px-5 py-2.5 font-semibold text-white hover:bg-blue-700">Place an Order</a>
            </div>

        </div>
    </section>
@endsection
