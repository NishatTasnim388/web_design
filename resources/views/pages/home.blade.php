{{-- Home page: GET /  (PageController@home gives $services, $portfolio and $steps) --}}
@extends('layouts.public')

@section('title', 'Home')

@section('content')

    {{-- 1. Hero: the first thing a visitor sees. Text on the left, a drawn browser window on the right. --}}
    <section class="relative overflow-hidden bg-gradient-to-br from-ink via-brand-900 to-brand-800 text-white">
        {{-- Soft coloured shapes in the background --}}
        <div class="pointer-events-none absolute -top-40 right-0 h-[28rem] w-[28rem] rounded-full bg-brand-400/20 blur-3xl"></div>
        <div class="pointer-events-none absolute -left-32 top-40 h-72 w-72 rounded-full bg-brand-300/20 blur-3xl"></div>

        <div class="relative mx-auto grid max-w-7xl items-center gap-14 px-4 pb-14 pt-10 sm:py-20 md:py-28 lg:grid-cols-2">
            <div>
                <span class="inline-flex items-center gap-2 rounded-full border border-white/25 bg-white/10 px-3 py-1 text-sm font-medium text-blue-50 backdrop-blur">
                    <x-icon name="sparkles" class="h-4 w-4" /> Web design studio in Bangladesh
                </span>
                <h1 class="font-display mt-5 text-[2.1rem] font-bold leading-[1.15] tracking-tight text-white sm:mt-6 sm:text-5xl md:text-6xl">
                    Your business deserves a
                    <span class="text-gold-400">great website</span>
                </h1>
                <p class="mt-5 max-w-xl text-base leading-relaxed text-blue-100 sm:mt-6 sm:text-lg">
                    {{ config('company.tagline') }} Tell us what you need, get a clear price and deadline, and follow your project step by step.
                </p>
                <div class="mt-8 grid grid-cols-2 gap-3 sm:mt-9 sm:flex">
                    <a href="{{ route('customer.orders.create') }}" class="btn btn-white btn-lg whitespace-nowrap px-3 text-sm sm:px-6 sm:text-base">
                        Place an Order <x-icon name="arrow-right" class="h-4 w-4" />
                    </a>
                    <a href="{{ route('portfolio') }}" class="btn btn-lg whitespace-nowrap border border-white/40 px-3 text-sm text-white hover:bg-white/10 sm:px-6 sm:text-base">See our work</a>
                </div>

                <ul class="mt-8 flex flex-wrap gap-x-5 gap-y-2 text-sm text-blue-100 sm:mt-10">
                    <li class="flex items-center gap-2"><x-icon name="check-circle" class="h-5 w-5 text-gold-400" /> Only 30% to start</li>
                    <li class="flex items-center gap-2"><x-icon name="check-circle" class="h-5 w-5 text-gold-400" /> Track every step</li>
                    <li class="flex items-center gap-2"><x-icon name="check-circle" class="h-5 w-5 text-gold-400" /> Secure payment</li>
                </ul>
            </div>

            {{-- A browser window drawn with boxes (no image file needed). Hidden on phones. --}}
            <div class="relative hidden lg:block" aria-hidden="true">
                <div class="rotate-1 rounded-2xl border border-white/20 bg-white text-gray-700 shadow-2xl shadow-black/30">
                    <div class="flex items-center gap-1.5 border-b border-line px-4 py-3">
                        <span class="h-3 w-3 rounded-full bg-red-400"></span>
                        <span class="h-3 w-3 rounded-full bg-amber-400"></span>
                        <span class="h-3 w-3 rounded-full bg-green-400"></span>
                        <span class="ml-4 h-5 flex-1 rounded-md bg-gray-100"></span>
                    </div>
                    <div class="p-6">
                        <div class="rounded-xl bg-gradient-to-br from-brand-600 to-brand-400 p-6">
                            <div class="h-3 w-24 rounded bg-white/40"></div>
                            <div class="mt-4 h-5 w-56 rounded bg-white"></div>
                            <div class="mt-2 h-5 w-40 rounded bg-white/80"></div>
                            <div class="mt-5 h-8 w-28 rounded-lg bg-white/90"></div>
                        </div>
                        <div class="mt-5 grid grid-cols-3 gap-4">
                            @foreach (['bg-brand-100', 'bg-amber-100', 'bg-sky-100'] as $color)
                                <div class="rounded-lg border border-line p-3">
                                    <div class="h-8 w-8 rounded-lg {{ $color }}"></div>
                                    <div class="mt-3 h-2.5 w-full rounded bg-gray-200"></div>
                                    <div class="mt-1.5 h-2.5 w-2/3 rounded bg-gray-100"></div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                {{-- Small floating "order status" card --}}
                <div class="absolute -bottom-8 -left-10 flex items-center gap-3 rounded-xl border border-line bg-white p-4 shadow-xl">
                    <span class="flex h-10 w-10 items-center justify-center rounded-full bg-green-100 text-green-600"><x-icon name="check" /></span>
                    <div>
                        <p class="text-sm font-semibold text-gray-900">Preview approved</p>
                        <p class="text-xs text-gray-500">Order #24 · Business Website</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- 2. Services (from the database): only the first 3 here --}}
    <section class="relative overflow-hidden">
    <div class="pointer-events-none absolute -left-24 top-24 h-72 w-72 rounded-full bg-brand-100/60 blur-3xl"></div>
    <div class="pointer-events-none absolute -right-24 bottom-10 h-72 w-72 rounded-full bg-brand-100/60 blur-3xl"></div>
    <div class="relative mx-auto max-w-7xl px-4 py-14 sm:py-24">
        <x-section-title eyebrow="Services" title="What we build" subtitle="Choose the kind of website you need. We will send you a price and a deadline." />

        @if ($services->isEmpty())
            <p class="py-8 text-center text-gray-500">No services are available right now.</p>
        @else
            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($services->take(3) as $service)
                    <x-service-card :service="$service" :accent="$loop->index" />
                @endforeach
            </div>
        @endif

        <div class="mt-8 text-center sm:mt-12">
            <a href="{{ route('services') }}" class="btn btn-outline">View all services <x-icon name="arrow-right" class="h-4 w-4" /></a>
        </div>
    </div>
    </section>

    {{-- 3. How it works: 4 steps --}}
    <section class="border-y border-line bg-gradient-to-br from-brand-50 via-white to-brand-50">
        <div class="mx-auto max-w-7xl px-4 py-14 sm:py-24">
            <x-section-title eyebrow="Process" title="How it works" subtitle="A simple, clear process from your first message to your finished website." />
            <ol class="relative grid grid-cols-2 gap-x-4 gap-y-8 lg:grid-cols-4 lg:gap-6">
                {{-- The thin line behind the numbers (only on large screens) --}}
                <div class="absolute left-[12.5%] right-[12.5%] top-7 hidden h-0.5 bg-gradient-to-r from-brand-200 via-gold-300 to-brand-200 lg:block"></div>

                {{-- $loop->iteration = 1, 2, 3, 4 (the step number) --}}
                @php
                    // The same calm style for every step
                    $stepColors = [
                        'from-brand-800 to-ink shadow-brand-900/30',
                        'from-brand-800 to-ink shadow-brand-900/30',
                        'from-brand-800 to-ink shadow-brand-900/30',
                        'from-brand-800 to-ink shadow-brand-900/30',
                    ];
                @endphp
                @foreach ($steps as $step)
                    <li class="relative text-center">
                        <span class="relative mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-gradient-to-br font-display text-lg font-bold text-gold-300 shadow-lg ring-8 ring-white {{ $stepColors[$loop->index % 4] }} sm:h-14 sm:w-14 sm:text-xl">
                            {{ $loop->iteration }}
                        </span>
                        <h3 class="mt-4 text-sm font-semibold text-gray-900 sm:mt-5 sm:text-base">{{ $step[0] }}</h3>
                        <p class="mx-auto mt-1.5 max-w-[15rem] text-xs leading-relaxed text-gray-500 sm:mt-2 sm:text-sm">{{ $step[1] }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- 4. Recent work: our live shop websites (featured). If there are none, the latest customer projects. --}}
    <section class="bg-gradient-to-b from-white via-sky-50/60 to-white">
    <div class="mx-auto max-w-7xl px-4 py-14 sm:py-24">
        <x-section-title eyebrow="Recent work" title="Live websites we built" subtitle="Online shops, food ordering, events and more, live right now. Open one and try it yourself." />

        @if ($featured->isNotEmpty())
            <x-live-websites :featured="$featured" />
        @elseif ($portfolio->isNotEmpty())
            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($portfolio as $item)
                    <x-portfolio-card :item="$item" :accent="$loop->index" />
                @endforeach
            </div>
        @else
            <p class="py-8 text-center text-gray-500">No projects to show yet.</p>
        @endif

        <div class="mt-8 text-center sm:mt-12">
            <a href="{{ route('portfolio') }}" class="btn btn-outline">See all our work <x-icon name="arrow-right" class="h-4 w-4" /></a>
        </div>
    </div>
    </section>

    {{-- Reviews of our customers (only the ones they allowed) --}}
    @if ($reviews->isNotEmpty())
        <section class="mx-auto max-w-7xl px-4 pb-14 sm:pb-20">
            <x-section-title eyebrow="Reviews" title="What our customers say" subtitle="Real words from customers whose website we delivered." />
            <div class="mt-8 grid gap-5 md:grid-cols-3 sm:mt-12">
                @foreach ($reviews as $review)
                    <x-review-card :review="$review" />
                @endforeach
            </div>
        </section>
    @endif

    {{-- 5. Call to action --}}
    <section class="mx-auto max-w-7xl px-4 pb-14 sm:pb-24">
        <div class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-ink via-brand-900 to-brand-800 px-5 py-10 text-center text-white sm:px-6 sm:py-16 md:px-16">
            <div class="pointer-events-none absolute -right-16 -top-16 h-64 w-64 rounded-full bg-brand-400/20 blur-2xl"></div>
            <h2 class="font-display relative text-2xl font-bold tracking-tight sm:text-3xl md:text-4xl">Ready to start your website?</h2>
            <p class="relative mx-auto mt-3 max-w-xl text-base text-brand-100 sm:mt-4 sm:text-lg">Create a free account, tell us what you need, and get an offer. You pay nothing until you accept it.</p>
            <div class="relative mt-8 flex flex-col justify-center gap-3 sm:flex-row">
                <a href="{{ route('customer.orders.create') }}" class="btn btn-white btn-lg">Place an Order <x-icon name="arrow-right" class="h-4 w-4" /></a>
                <a href="{{ route('contact') }}" class="btn btn-lg border border-white/40 text-white hover:bg-white/10">Contact us</a>
            </div>
        </div>
    </section>

@endsection
