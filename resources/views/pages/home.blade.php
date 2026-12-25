{{-- Home page: GET /  (PageController@home gives $services, $portfolio and $steps) --}}
@extends('layouts.public')

@section('title', 'Home')

@section('content')

    {{-- 1. Hero: the first thing a visitor sees. Text on the left, screenshots of two websites we built on the right. --}}
    <section class="relative overflow-hidden bg-gradient-to-br from-ink via-brand-900 to-brand-800 text-white">
        {{-- A very light grid of lines in the background --}}
        <div class="pointer-events-none absolute inset-0 bg-[linear-gradient(rgba(255,255,255,0.04)_1px,transparent_1px),linear-gradient(90deg,rgba(255,255,255,0.04)_1px,transparent_1px)] bg-[size:56px_56px]"></div>

        <div class="relative mx-auto grid max-w-7xl items-center gap-14 px-4 pb-14 pt-10 sm:py-16 lg:grid-cols-2 lg:py-12">
            <div>
                <p class="flex items-center gap-2 text-sm font-medium text-blue-100">
                    <span class="h-2 w-2 rounded-full bg-emerald-400"></span> Web design &amp; development studio · Dhaka
                </p>
                <h1 class="font-display mt-5 text-[2.1rem] font-bold leading-[1.15] tracking-tight text-white sm:mt-6 sm:text-5xl lg:mt-4">
                    Your business deserves a
                    <span class="text-gold-400">great website</span>
                </h1>
                <p class="mt-5 max-w-xl text-base leading-relaxed text-blue-100 sm:mt-6 sm:text-lg lg:mt-4">
                    {{ config('company.tagline') }} Tell us what you need, get a clear price and deadline, and follow your project step by step.
                </p>
                <div class="mt-8 grid grid-cols-2 gap-3 sm:flex lg:mt-6">
                    <a href="{{ route('customer.orders.create') }}" class="btn btn-white btn-lg whitespace-nowrap px-3 text-sm sm:px-6 sm:text-base">
                        Place an Order <x-icon name="arrow-right" class="h-4 w-4" />
                    </a>
                    <a href="{{ route('portfolio') }}" class="btn btn-lg whitespace-nowrap border border-white/40 px-3 text-sm text-white hover:bg-white/10 sm:px-6 sm:text-base">See our work</a>
                </div>

                <ul class="mt-8 flex flex-wrap gap-x-5 gap-y-2 text-sm text-blue-100 lg:mt-6">
                    <li class="flex items-center gap-2"><x-icon name="check-circle" class="h-5 w-5 text-gold-400" /> Only 30% to start</li>
                    <li class="flex items-center gap-2"><x-icon name="check-circle" class="h-5 w-5 text-gold-400" /> Track every step</li>
                    <li class="flex items-center gap-2"><x-icon name="check-circle" class="h-5 w-5 text-gold-400" /> Secure payment</li>
                </ul>
            </div>

            {{-- Two real websites we built, as screenshots: FoodHub in front, Nirmaan Living behind. Hidden on phones. --}}
            <div class="relative hidden pb-10 pt-4 lg:block">
                {{-- Behind: tilted to the right, a bit higher --}}
                <a href="{{ route('portfolio') }}" class="absolute right-0 top-0 w-[86%] rotate-3 overflow-hidden rounded-xl border border-white/20 bg-white shadow-2xl shadow-black/40 transition hover:rotate-2" aria-label="Nirmaan Living website">
                    <img src="{{ asset('images/work/nirmaan-living.png') }}" alt="" class="block w-full" width="1000" height="520">
                </a>

                {{-- In front: lower and to the left --}}
                <a href="{{ route('portfolio') }}" class="relative mt-28 block w-[90%] -rotate-2 overflow-hidden rounded-xl border border-white/20 bg-white shadow-2xl shadow-black/50 transition hover:-rotate-1" aria-label="FoodHub website">
                    <img src="{{ asset('images/work/foodhub.png') }}" alt="FoodHub, a food delivery website we built" class="block w-full" width="1000" height="520">
                </a>

                {{-- Small label: these are real projects --}}
                <a href="{{ route('portfolio') }}" class="absolute bottom-0 right-4 flex items-center gap-3 rounded-xl border border-line bg-white p-3 pr-4 text-left shadow-xl transition hover:-translate-y-0.5">
                    <span class="flex h-9 w-9 items-center justify-center rounded-full bg-green-100 text-green-600"><x-icon name="globe" class="h-5 w-5" /></span>
                    <span>
                        <span class="block text-sm font-semibold text-gray-900">Real websites we built</span>
                        <span class="block text-xs text-gray-500">See all our work &rarr;</span>
                    </span>
                </a>
            </div>
        </div>

        {{-- Facts in numbers, from the database --}}
        <div class="relative border-t border-white/10 bg-black/10">
            <dl class="mx-auto grid max-w-7xl grid-cols-2 gap-y-6 px-4 py-6 sm:py-7 lg:grid-cols-4">
                @foreach ($facts as [$number, $label])
                    <div class="flex flex-col px-2 lg:border-l lg:border-white/10 lg:px-8 lg:first:border-l-0 lg:first:pl-0">
                        <dt class="order-2 text-sm text-blue-100">{{ $label }}</dt>
                        <dd class="font-display text-2xl font-bold text-white sm:text-3xl">{{ $number }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>
    </section>

    {{-- 2. Services (from the database): only the first 3 here --}}
    <section>
    <div class="mx-auto max-w-7xl px-4 py-10 sm:py-16">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <x-section-title align="left" eyebrow="Services" title="What we build" subtitle="Choose the kind of website you need. We will send you a price and a deadline." />
            <a href="{{ route('services') }}" class="mb-6 inline-flex items-center gap-1.5 text-sm font-semibold text-brand-700 hover:underline sm:mb-8">All {{ $services->count() }} services <x-icon name="arrow-right" class="h-4 w-4" /></a>
        </div>

        @if ($services->isEmpty())
            <p class="py-8 text-center text-gray-500">No services are available right now.</p>
        @else
            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($services->take(3) as $service)
                    <x-service-card :service="$service" :accent="$loop->index" />
                @endforeach
            </div>
        @endif
    </div>
    </section>

    {{-- 3. How it works: 4 steps --}}
    <section class="border-y border-line bg-gradient-to-br from-brand-50 via-white to-violet-50">
        <div class="mx-auto max-w-7xl px-4 py-10 sm:py-16">
            <x-section-title eyebrow="Process" title="How it works" subtitle="A simple, clear process from your first message to your finished website." />
            <ol class="relative grid grid-cols-2 gap-x-4 gap-y-8 lg:grid-cols-4 lg:gap-6">
                {{-- The thin line behind the numbers (only on large screens) --}}
                <div class="absolute left-[12.5%] right-[12.5%] top-7 hidden h-0.5 bg-gradient-to-r from-blue-300 via-amber-300 to-emerald-300 lg:block"></div>

                {{-- $loop->iteration = 1, 2, 3, 4 (the step number) --}}
                @foreach ($steps as $step)
                    {{-- Blue, purple, orange, green: one colour for each step --}}
                    @php $tone = \App\Support\Tones::get([0, 2, 3, 1][$loop->index % 4]); @endphp
                    <li class="relative text-center">
                        <span class="relative mx-auto flex h-14 w-14 items-center justify-center rounded-2xl shadow-lg ring-8 ring-white/80 {{ $tone['solid'] }}">
                            <x-icon :name="$step[2]" class="h-6 w-6" />
                            <span class="absolute -right-2 -top-2 flex h-6 w-6 items-center justify-center rounded-full bg-white text-xs font-bold text-ink shadow ring-1 ring-line">{{ $loop->iteration }}</span>
                        </span>
                        <h3 class="mt-4 text-sm font-semibold text-gray-900 sm:mt-5 sm:text-base">{{ $step[0] }}</h3>
                        <p class="mx-auto mt-1.5 max-w-[15rem] text-xs leading-relaxed text-gray-500 sm:mt-2 sm:text-sm">{{ $step[1] }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- 4. Recent work: our live shop websites (featured). If there are none, the latest customer projects. --}}
    <section>
    <div class="mx-auto max-w-7xl px-4 py-10 sm:py-16">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <x-section-title align="left" eyebrow="Recent work" title="Live websites we built" subtitle="Online shops, food ordering, events and more. Open one and try it yourself." />
            <a href="{{ route('portfolio') }}" class="mb-6 inline-flex items-center gap-1.5 text-sm font-semibold text-brand-700 hover:underline sm:mb-8">See all {{ $featured->count() }} websites <x-icon name="arrow-right" class="h-4 w-4" /></a>
        </div>

        @if ($featured->isNotEmpty())
            <x-live-websites :featured="$featured->take(6)" :grouped="false" />
        @elseif ($portfolio->isNotEmpty())
            <div class="grid gap-6 sm:grid-cols-2">
                @foreach ($portfolio as $item)
                    <x-portfolio-card :item="$item" :accent="$loop->index" />
                @endforeach
            </div>
        @else
            <p class="py-8 text-center text-gray-500">No projects to show yet.</p>
        @endif

    </div>
    </section>

    {{-- Reviews of our customers (only the ones they allowed) --}}
    @if ($reviews->isNotEmpty())
        <section class="border-t border-line bg-gradient-to-br from-amber-50 via-white to-rose-50">
        <div class="mx-auto max-w-7xl px-4 py-10 sm:py-14">
            <x-section-title eyebrow="Reviews" title="What our customers say"
                :subtitle="'Rated '.$rating[0].' out of 5 by '.$rating[1].' customers whose website we delivered.'" />
            <div class="grid grid-cols-1 gap-5 md:grid-cols-3">
                @foreach ($reviews as $review)
                    <x-review-card :review="$review" :tone="[0, 4, 1][$loop->index % 3]" />
                @endforeach
            </div>
        </div>
        </section>
    @endif

    {{-- 5. Call to action --}}
    <section class="mx-auto max-w-7xl px-4 py-10 sm:py-14">
        <div class="relative overflow-hidden rounded-3xl bg-ink px-5 py-10 text-center text-white sm:px-6 sm:py-16 md:px-16">
            <h2 class="font-display relative text-2xl font-bold tracking-tight sm:text-3xl md:text-4xl">Ready to start your website?</h2>
            <p class="relative mx-auto mt-3 max-w-xl text-base text-brand-100 sm:mt-4 sm:text-lg">Create a free account, tell us what you need, and get an offer. You pay nothing until you accept it.</p>
            <div class="relative mt-8 flex flex-col justify-center gap-3 sm:flex-row">
                <a href="{{ route('customer.orders.create') }}" class="btn btn-white btn-lg">Place an Order <x-icon name="arrow-right" class="h-4 w-4" /></a>
                <a href="{{ route('contact') }}" class="btn btn-lg border border-white/40 text-white hover:bg-white/10">Contact us</a>
            </div>
        </div>
    </section>

@endsection
