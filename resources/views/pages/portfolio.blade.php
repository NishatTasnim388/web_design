{{--
    Portfolio page: GET /portfolio
    PageController@portfolio gives $featured (our live shop websites) and $portfolio (customer projects).
--}}
@extends('layouts.public')

@section('title', 'Portfolio')

@section('content')
    <x-page-header
        eyebrow="Portfolio"
        title="Our Work"
        subtitle="Live websites we built, and projects we delivered for our customers (shown with their permission)." />

    {{-- 1. Live websites (featured) --}}
    @if ($featured->isNotEmpty())
        <section class="mx-auto max-w-6xl px-4 pt-10 sm:pt-16">
            <p class="mb-2 inline-block rounded-full bg-gradient-to-r from-pink-500 to-orange-400 px-3 py-0.5 text-xs font-semibold uppercase tracking-wider text-white shadow-sm shadow-pink-500/30">Live now</p>
            <h2 class="mb-1 text-xl font-bold tracking-tight text-gray-900 sm:text-2xl">Live websites</h2>
            <p class="mb-6 text-gray-500">Open any of them and try it yourself.</p>
            <div class="grid gap-6 sm:grid-cols-2">
                @foreach ($featured as $service)
                    <x-work-card :service="$service" :accent="$loop->index" />
                @endforeach
            </div>
        </section>
    @endif

    {{-- 2. Customer projects --}}
    <section class="mx-auto max-w-6xl px-4 py-10 sm:py-16">
        <p class="mb-2 inline-block rounded-full bg-gradient-to-r from-emerald-500 to-teal-400 px-3 py-0.5 text-xs font-semibold uppercase tracking-wider text-white shadow-sm shadow-emerald-500/30">Delivered</p>
        <h2 class="mb-1 text-xl font-bold tracking-tight text-gray-900 sm:text-2xl">Customer projects</h2>
        <p class="mb-6 text-gray-500">Websites delivered through this system.</p>

        @if ($portfolio->isEmpty())
            <div class="card py-16 text-center">
                <x-icon name="briefcase" class="mx-auto h-10 w-10 text-gray-300" />
                <p class="mt-3 text-gray-500">No projects to show yet.</p>
            </div>
        @else
            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($portfolio as $item)
                    <x-portfolio-card :item="$item" :accent="$loop->index" />
                @endforeach
            </div>
        @endif
    </section>
@endsection
