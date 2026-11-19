{{-- Home page: GET /  (PageController@home gives $services, $portfolio and $steps) --}}
@extends('layouts.public')

@section('title', 'Home')

@section('content')

    {{-- 1. Hero: the first thing a visitor sees --}}
    <section class="bg-gradient-to-br from-blue-700 to-blue-500 text-white">
        <div class="mx-auto max-w-6xl px-4 py-20 text-center md:py-28">
            <h1 class="text-3xl font-bold leading-tight md:text-5xl">Your business deserves a great website</h1>
            <p class="mx-auto mt-4 max-w-2xl text-lg text-blue-100">{{ config('company.tagline') }}</p>
            <div class="mt-8 flex flex-col justify-center gap-3 sm:flex-row">
                <a href="{{ route('customer.orders.create') }}" class="rounded-md bg-white px-5 py-2.5 font-semibold text-blue-600 hover:bg-blue-50">Place an Order</a>
                <a href="{{ route('portfolio') }}" class="rounded-md border border-white px-5 py-2.5 font-semibold text-white hover:bg-blue-600">See our work</a>
            </div>
        </div>
    </section>

    {{-- 2. Services (from the database): only the first 3 here --}}
    <section class="mx-auto max-w-6xl px-4 py-16">
        <x-section-title title="Our Services" subtitle="Choose the kind of website you need." />

        @if ($services->isEmpty())
            <p class="py-8 text-center text-gray-500">No services are available right now.</p>
        @else
            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($services->take(3) as $service)
                    <x-service-card :service="$service" />
                @endforeach
            </div>
        @endif

        <div class="mt-8 text-center">
            <a href="{{ route('services') }}" class="inline-block rounded-md border border-blue-600 bg-white px-5 py-2.5 font-semibold text-blue-600 hover:bg-blue-50">All services</a>
        </div>
    </section>

    {{-- 3. How it works: 4 steps --}}
    <section class="bg-white">
        <div class="mx-auto max-w-6xl px-4 py-16">
            <x-section-title title="How it works" />
            <ol class="grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                {{-- $loop->iteration = 1, 2, 3, 4 (the step number) --}}
                @foreach ($steps as $step)
                    <li class="text-center">
                        <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-blue-100 text-xl font-bold text-blue-700">
                            {{ $loop->iteration }}
                        </span>
                        <h3 class="mt-3 font-semibold text-gray-800">{{ $step[0] }}</h3>
                        <p class="mt-1 text-sm text-gray-600">{{ $step[1] }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- 4. Recent work: latest 3 portfolio items --}}
    <section class="mx-auto max-w-6xl px-4 py-16">
        <x-section-title title="Recent Work" subtitle="Some websites we have delivered." />

        @if ($portfolio->isEmpty())
            <p class="py-8 text-center text-gray-500">No projects to show yet.</p>
        @else
            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($portfolio as $item)
                    <x-portfolio-card :item="$item" />
                @endforeach
            </div>
        @endif
    </section>

@endsection
