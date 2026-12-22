{{--
    Services page: GET /services  (PageController@services gives $services)
    The services are shown group by group (Service::group()), with a row of links to jump to a group.
--}}
@extends('layouts.public')

@section('title', 'Services')

@section('content')
    <x-page-header
        eyebrow="Services"
        title="Our Services"
        subtitle="Pick the kind of website you need and place an order. We will review it and send you a price and a deadline." />

    @php
        // ['Online shops' => [services...], ...] in the order of Service::GROUPS
        $groups = $services->groupBy(fn ($service) => $service->group())
            ->sortBy(fn ($list, $group) => array_search($group, \App\Models\Service::GROUPS));

        // What every website includes: [icon, title, text]
        $includes = [
            ['device', 'Works on every phone', 'Every page is made for phones, tablets and computers.'],
            ['banknotes', 'Clear price first', 'You get a fixed price and a deadline before you pay.'],
            ['shield', 'Only 30% to start', 'Pay the rest after you approve the preview.'],
            ['clock', 'Follow every step', 'See the progress and check the work from your account.'],
        ];
    @endphp

    {{-- What every website includes --}}
    <section class="border-b border-line bg-white">
        <div class="mx-auto grid max-w-7xl grid-cols-2 gap-4 px-4 py-6 sm:gap-6 sm:py-8 lg:grid-cols-4">
            @foreach ($includes as [$icon, $title, $text])
                @php $tone = \App\Support\Tones::get([0, 1, 3, 2][$loop->index]); @endphp
                <div class="flex items-center gap-3 sm:items-start">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl ring-1 sm:h-10 sm:w-10 {{ $tone['icon'] }}"><x-icon :name="$icon" class="h-5 w-5" /></span>
                    <div>
                        <p class="text-sm font-semibold text-gray-900 sm:text-base">{{ $title }}</p>
                        <p class="mt-0.5 hidden text-sm leading-relaxed text-gray-500 sm:block">{{ $text }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    <section class="bg-canvas">
        <div class="mx-auto max-w-7xl px-4 py-8 sm:py-12">
            @if ($services->isEmpty())
                <p class="py-8 text-center text-gray-500">No services are available right now.</p>
            @else
                <p class="mb-4 text-sm text-gray-500">
                    Want to see websites we finished? <a href="{{ route('portfolio') }}" class="font-semibold text-brand-700 hover:underline">See our portfolio &rarr;</a>
                </p>

                {{-- Jump to a group --}}
                {{-- Phone: one row that scrolls sideways. Bigger screens: wraps. --}}
                <div class="-mx-4 mb-8 flex gap-2 overflow-x-auto px-4 pb-1 [scrollbar-width:none] sm:mx-0 sm:flex-wrap sm:px-0">
                    @foreach ($groups as $group => $list)
                        <a href="#{{ \Illuminate\Support\Str::slug($group) }}" class="inline-flex shrink-0 items-center gap-2 whitespace-nowrap rounded-full border border-line bg-white px-4 py-2 text-sm font-semibold text-gray-700 shadow-sm transition hover:border-brand-300 hover:text-brand-700">
                            {{ $group }} <span class="rounded-full bg-gray-100 px-2 text-xs text-gray-500">{{ $list->count() }}</span>
                        </a>
                    @endforeach
                </div>

                @php $number = 0; @endphp
                @foreach ($groups as $group => $list)
                    <div id="{{ \Illuminate\Support\Str::slug($group) }}" class="scroll-mt-24 {{ $loop->first ? '' : 'mt-10' }}">
                        <h2 class="mb-5 flex items-center gap-3 text-xl font-bold tracking-tight text-gray-900 sm:text-2xl">
                            {{ $group }}
                            <span class="h-px flex-1 bg-line"></span>
                        </h2>
                        <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                            @foreach ($list as $service)
                                <x-service-tile :service="$service" :tone="$number" />
                                @php $number++; @endphp
                            @endforeach
                        </div>
                    </div>
                @endforeach
            @endif

            <div class="mt-10 flex flex-col items-center justify-between gap-4 rounded-2xl bg-ink p-6 text-center text-white sm:p-8 md:flex-row md:text-left">
                <div>
                    <h2 class="font-display text-2xl font-bold">Not sure which one you need?</h2>
                    <p class="mt-1 text-blue-100">Describe your idea in the order form. We will suggest the right service in our offer.</p>
                </div>
                <a href="{{ route('customer.orders.create') }}" class="btn btn-white shrink-0">Place an Order <x-icon name="arrow-right" class="h-4 w-4" /></a>
            </div>
        </div>
    </section>
@endsection
