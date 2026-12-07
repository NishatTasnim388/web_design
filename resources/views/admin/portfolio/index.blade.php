{{--
    Portfolio for the admin: GET /admin/portfolio  (plan Day 38)
    Admin\PortfolioController@index gives $ready (delivered, permission given, not added yet) and $items (already shown).
--}}
@extends('layouts.dashboard')

@section('title', 'Portfolio')

@section('content')
    <div class="mb-6">
        <h1 class="page-title flex items-center gap-3"><x-page-icon name="trophy" color="amber" /> <span class="min-w-0">Portfolio</span></h1>
        <p class="page-subtitle">Show delivered projects on the public website, only when the customer gave permission.</p>
    </div>

    {{-- 1. Ready to add --}}
    <h2 class="mb-3 text-lg font-semibold text-gray-900">Ready to add</h2>
    @forelse ($ready as $order)
        <div class="card mb-4 border-l-4 border-l-green-500 p-5 sm:p-6">
            <p class="font-semibold text-gray-900">
                <a href="{{ route('admin.orders.show', $order) }}" class="hover:text-brand-700">Order #{{ $order->id }}</a>
                · {{ $order->service->name }}
            </p>
            <p class="text-sm text-gray-500">{{ $order->customer->name }} gave permission to show this project.</p>

            <details class="mt-4 border-t border-line pt-4" @if ($errors->any() && old('order') == $order->id) open @endif>
                <summary class="btn btn-primary inline-flex cursor-pointer px-3 py-2 text-sm"><x-icon name="plus" class="h-4 w-4" /> Add to portfolio</summary>
                {{-- enctype="multipart/form-data": needed to upload a picture --}}
                <form method="POST" action="{{ route('admin.portfolio.store', $order) }}" enctype="multipart/form-data" class="mt-4" novalidate>
                    @csrf
                    <input type="hidden" name="order" value="{{ $order->id }}">
                    <x-form-input label="Title" name="title" placeholder="e.g. Green Leaf Restaurant" />
                    <x-form-textarea label="Short description" name="description" rows="3" />
                    <div class="mb-5">
                        <label for="image_{{ $order->id }}" class="form-label">Picture of the website</label>
                        <input id="image_{{ $order->id }}" name="image" type="file" accept=".jpg,.jpeg,.png,.webp"
                               class="form-field border-gray-300 bg-white">
                        @if (old('order') == $order->id)
                            @error('image')
                                <p class="form-error">{{ $message }}</p>
                            @enderror
                        @endif
                    </div>
                    <x-form-input label="Link to the live website (optional)" name="live_link" type="url" placeholder="https://" :value="$order->delivery_link" />
                    <button type="submit" class="btn btn-primary">Publish on the website</button>
                </form>
            </details>
        </div>
    @empty
        <div class="card mb-4 px-6 py-10 text-center text-sm text-gray-500">
            No delivered project is waiting. A project appears here when it is Completed and the customer allowed it.
        </div>
    @endforelse

    {{-- 2. Already on the website --}}
    <h2 class="mb-3 mt-10 text-lg font-semibold text-gray-900">On the website now ({{ $items->count() }})</h2>
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($items as $item)
            <div class="card overflow-hidden">
                <img src="{{ asset($item->image) }}" alt="{{ $item->title }}" loading="lazy" class="aspect-[16/10] w-full object-cover">
                <div class="p-4">
                    <p class="font-semibold text-gray-900">{{ $item->title }}</p>
                    <p class="text-xs text-gray-400">{{ $item->order->service->name }} · {{ $item->published_at->format('d M Y') }}</p>
                </div>
            </div>
        @endforeach
    </div>
@endsection
