{{--
    About us page: GET /about  (PageController@about gives $team and $facts)
    Who we are, our numbers (from the database), how we work, and our team (users with the admin or team role).
--}}
@extends('layouts.public')

@section('title', 'About us')

@section('content')
    <x-page-header
        eyebrow="About"
        title="About us"
        subtitle="A small web design and development team in Dhaka. We build websites for shops, restaurants, companies and organisations." />

    @php
        // How we work: [icon, title, text]
        $values = [
            ['banknotes', 'Price before work', 'You get a fixed price and a deadline first. No surprise bills later.'],
            ['clock', 'You see every step', 'Your account shows the progress, the work to check and every payment.'],
            ['check-circle', 'You approve the preview', 'You pay the last 70% only after you are happy with the website.'],
            ['device', 'Made for phones', 'Most of your customers will open your website on a phone. We build for that first.'],
        ];
    @endphp

    {{-- 1. Who we are + numbers --}}
    <section class="mx-auto max-w-7xl px-4 py-10 sm:py-14">
        <div class="grid items-center gap-10 lg:grid-cols-2">
            <div>
                <p class="mb-2 text-sm font-semibold text-brand-600">Who we are</p>
                <h2 class="font-display text-2xl font-bold tracking-tight text-ink sm:text-3xl">Websites that help small businesses sell more</h2>
                <div class="mt-4 space-y-3 leading-relaxed text-gray-600">
                    <p>{{ config('company.name') }} designs and builds websites for businesses in Bangladesh: online shops, food ordering, company profiles, real estate, travel, events and more.</p>
                    <p>We keep the work simple and open. You tell us what you need, we send a price and a deadline, and you follow the work from your own account until the website is live.</p>
                </div>
                <div class="mt-6 flex flex-wrap gap-3">
                    <a href="{{ route('portfolio') }}" class="btn btn-primary">See our work <x-icon name="arrow-right" class="h-4 w-4" /></a>
                    <a href="{{ route('contact') }}" class="btn btn-outline">Talk to us</a>
                </div>
            </div>

            {{-- Our numbers, counted from the database --}}
            <dl class="grid grid-cols-2 gap-4">
                @foreach ($facts as [$number, $label])
                    @php $tone = \App\Support\Tones::get([0, 1, 2, 3][$loop->index % 4]); @endphp
                    <div class="flex flex-col rounded-2xl p-5 ring-1 sm:p-6 {{ $tone['soft'] }} {{ $tone['ring'] }}">
                        <dt class="order-2 mt-1 text-sm text-gray-600">{{ $label }}</dt>
                        <dd class="font-display text-3xl font-bold sm:text-4xl {{ $tone['text'] }}">{{ $number }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>
    </section>

    {{-- 2. How we work --}}
    <section class="border-y border-line bg-gradient-to-br from-brand-50 via-white to-violet-50">
        <div class="mx-auto max-w-7xl px-4 py-10 sm:py-14">
            <x-section-title eyebrow="How we work" title="What you can expect from us" />
            <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($values as [$icon, $title, $text])
                    @php $tone = \App\Support\Tones::get([0, 2, 1, 3][$loop->index % 4]); @endphp
                    <div class="rounded-2xl border border-line bg-white p-5 shadow-sm">
                        <div class="flex items-center gap-3">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl {{ $tone['solid'] }}"><x-icon :name="$icon" class="h-5 w-5" /></span>
                            <h3 class="font-semibold text-gray-900">{{ $title }}</h3>
                        </div>
                        <p class="mt-3 text-sm leading-relaxed text-gray-500">{{ $text }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- 3. Our team (from the users table) --}}
    @if ($team->isNotEmpty())
        <section class="mx-auto max-w-7xl px-4 py-10 sm:py-14">
            <x-section-title eyebrow="Our team" title="The people who build your website" subtitle="Every project has a project lead and a team of designers, developers and a writer." />
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($team as $member)
                    @php
                        $tone = \App\Support\Tones::get($loop->index);
                        $words = explode(' ', $member->name);
                        $initials = strtoupper(mb_substr($words[0], 0, 1).(isset($words[1]) ? mb_substr($words[1], 0, 1) : ''));
                        $job = $member->isAdmin() ? 'Founder & Project Lead' : ($member->skill ?: 'Team member');
                    @endphp
                    {{-- Round picture with the first letters of the name, then the name and the job on the right --}}
                    <div class="flex items-center gap-4 rounded-2xl border border-line bg-white p-4 shadow-sm">
                        <span class="flex size-12 shrink-0 items-center justify-center rounded-full text-base font-semibold ring-1 {{ $tone['icon'] }}">{{ $initials }}</span>
                        <div class="min-w-0">
                            <p class="truncate font-semibold text-gray-900">{{ $member->name }}</p>
                            <p class="truncate text-sm text-gray-500">{{ $job }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- 4. Call to action --}}
    <section class="mx-auto max-w-7xl px-4 pb-10 sm:pb-14">
        <div class="flex flex-col items-center justify-between gap-4 rounded-2xl bg-ink p-6 text-center text-white sm:p-8 md:flex-row md:text-left">
            <div>
                <h2 class="font-display text-2xl font-bold">Have a website in mind?</h2>
                <p class="mt-1 text-blue-100">Tell us about it. We reply with a price and a deadline.</p>
            </div>
            <div class="flex shrink-0 flex-wrap justify-center gap-3">
                <a href="{{ route('customer.orders.create') }}" class="btn btn-white">Place an Order <x-icon name="arrow-right" class="h-4 w-4" /></a>
                <a href="https://wa.me/{{ config('company.whatsapp') }}" target="_blank" rel="noopener noreferrer" class="btn bg-[#25D366] text-white hover:bg-[#1ebe5b]"><x-whatsapp-icon class="h-5 w-5" /> WhatsApp</a>
            </div>
        </div>
    </section>
@endsection
