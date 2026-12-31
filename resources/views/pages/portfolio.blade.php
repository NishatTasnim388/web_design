{{--
    Portfolio page: GET /portfolio
    PageController@portfolio gives $featured (our live websites) and $portfolio (customer projects).
    Every category is one coloured row of cards that slides left and right (x-slider-row).
    The chips at the top jump to a category.
--}}
@extends('layouts.public')

@section('title', 'Portfolio')

@section('content')
    <x-page-header
        eyebrow="Portfolio"
        title="Our Work"
        subtitle="Live websites we built: open any of them and try it yourself. Below them, projects we delivered for our customers." />

    @php
        // Live websites by category (demo_category), then the customer projects as the last row.
        $categories = $featured->groupBy(fn ($service) => $service->demo_category ?: 'More work');

        // An icon for each category (any other category gets the globe)
        $icons = ['Online shops' => 'cart', 'Food ordering' => 'bag', 'Corporate & real estate' => 'building', 'Travel & tourism' => 'map-pin'];

        // One short line under each category heading
        $lines = [
            'Online shops' => 'Shops for clothes, gadgets, skincare, furniture and CCTV, and marketplaces with many sellers.',
            'Food ordering' => 'Order food online from one restaurant or from many.',
            'Corporate & real estate' => 'Company profiles and property listings that bring in enquiries.',
            'Travel & tourism' => 'Tour, Hajj and Umrah packages with trip requests for travel agencies.',
        ];

        // Colour of each row: blue, orange, purple, green, pink ... (App\Support\Tones)
        $toneOrder = [0, 3, 2, 1, 4, 5];
        $toneOf = fn ($number) => \App\Support\Tones::get($toneOrder[$number % count($toneOrder)]);
        $rows = $categories->keys()->values();
    @endphp

    <section class="bg-gradient-to-b from-brand-50/60 via-white to-violet-50/40">
        <div class="mx-auto max-w-7xl px-4 py-8 sm:py-10">
            @if ($featured->isEmpty() && $portfolio->isEmpty())
                <div class="card py-16 text-center">
                    <x-icon name="briefcase" class="mx-auto h-10 w-10 text-gray-300" />
                    <p class="mt-3 text-gray-500">No projects to show yet.</p>
                </div>
            @else
                {{-- Jump to a category --}}
                <div class="-mx-4 mb-8 flex gap-2 overflow-x-auto px-4 pb-1 [scrollbar-width:none] sm:mx-0 sm:flex-wrap sm:px-0">
                    @foreach ($rows as $number => $category)
                        @php $tone = $toneOf($number); @endphp
                        <a href="#{{ \Illuminate\Support\Str::slug($category) }}" class="inline-flex shrink-0 items-center gap-2 whitespace-nowrap rounded-full bg-white px-4 py-2 text-sm font-semibold text-gray-700 shadow-sm ring-1 ring-line transition hover:-translate-y-0.5">
                            <span class="flex h-6 w-6 items-center justify-center rounded-full {{ $tone['solid'] }}"><x-icon :name="$icons[$category] ?? 'globe'" class="h-3.5 w-3.5" /></span>
                            {{ $category }} <span class="text-xs text-gray-400">{{ $categories[$category]->count() }}</span>
                        </a>
                    @endforeach
                    @if ($portfolio->isNotEmpty())
                        @php $tone = $toneOf($rows->count()); @endphp
                        <a href="#customer-projects" class="inline-flex shrink-0 items-center gap-2 whitespace-nowrap rounded-full bg-white px-4 py-2 text-sm font-semibold text-gray-700 shadow-sm ring-1 ring-line transition hover:-translate-y-0.5">
                            <span class="flex h-6 w-6 items-center justify-center rounded-full {{ $tone['solid'] }}"><x-icon name="briefcase" class="h-3.5 w-3.5" /></span>
                            Customer projects <span class="text-xs text-gray-400">{{ $portfolio->count() }}</span>
                        </a>
                    @endif
                </div>

                <div class="space-y-10">
                    {{-- 1. Our live websites, one slider for each category --}}
                    @foreach ($rows as $number => $category)
                        @php $tone = $toneOf($number); @endphp
                        <x-slider-row :id="\Illuminate\Support\Str::slug($category)" :icon="$icons[$category] ?? 'globe'" :title="$category"
                                      :count="$categories[$category]->count()" :subtitle="$lines[$category] ?? 'Websites we built. Open one and try it.'" :tone="$tone">
                            @foreach ($categories[$category] as $service)
                                <x-work-card :service="$service" :tone="$tone" class="slide" />
                            @endforeach
                        </x-slider-row>
                    @endforeach

                    {{-- 2. Customer projects (only the ones the customer allowed) --}}
                    @if ($portfolio->isNotEmpty())
                        @php $tone = $toneOf($rows->count()); @endphp
                        <x-slider-row id="customer-projects" icon="briefcase" title="Customer projects" :count="$portfolio->count()"
                                      subtitle="Websites we delivered to customers, shown with their permission." :tone="$tone">
                            @foreach ($portfolio as $item)
                                <x-portfolio-card :item="$item" :tone="$tone" class="slide" />
                            @endforeach
                        </x-slider-row>
                    @endif
                </div>
            @endif
        </div>
    </section>
@endsection
