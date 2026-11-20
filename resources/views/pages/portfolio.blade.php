{{-- Portfolio page: GET /portfolio  (PageController@portfolio gives $portfolio) --}}
@extends('layouts.public')

@section('title', 'Portfolio')

@section('content')
    <section class="mx-auto max-w-6xl px-4 py-12">
        <x-section-title title="Our Work" subtitle="Websites we have designed and delivered for our customers." />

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
