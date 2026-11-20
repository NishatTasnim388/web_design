{{-- Portfolio page: GET /portfolio  (PageController@portfolio gives $portfolio) --}}
@extends('layouts.public')

@section('title', 'Portfolio')

@section('content')
    <x-page-header
        eyebrow="Portfolio"
        title="Our Work"
        subtitle="Websites we have designed and delivered for our customers (shown with their permission)." />

    <section class="mx-auto max-w-6xl px-4 py-10 sm:py-16">
        @if ($portfolio->isEmpty())
            <div class="card py-16 text-center">
                <x-icon name="briefcase" class="mx-auto h-10 w-10 text-gray-300" />
                <p class="mt-3 text-gray-500">No projects to show yet.</p>
            </div>
        @else
            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($portfolio as $item)
                    <x-portfolio-card :item="$item" />
                @endforeach
            </div>
        @endif
    </section>
@endsection
