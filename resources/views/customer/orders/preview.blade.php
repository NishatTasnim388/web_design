{{--
    Preview page for the customer: GET /customer/orders/{id}/preview  (plan Day 33)
    Customer\PreviewController@show gives $order (status "Preview Sent") and $revisions (earlier requests).
    Two choices: Approve (then pay the 70%) or Request revisions with comments.
--}}
@extends('layouts.dashboard')

@section('title', 'Preview - Order #' . $order->id)

@section('content')
    <a href="{{ route('customer.orders.show', $order) }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-gray-500 hover:text-gray-900">
        <x-icon name="arrow-left" class="h-4 w-4" /> Order #{{ $order->id }}
    </a>

    <div class="mb-6 mt-3">
        <h1 class="page-title flex items-center gap-3"><x-page-icon name="globe" color="sky" /> <span class="min-w-0">Review your preview</span></h1>
        <p class="page-subtitle">{{ $order->service->name }} · Order #{{ $order->id }}</p>
    </div>

    {{-- 1. The preview link --}}
    <div class="card mb-6 p-5 sm:p-6">
        <h2 class="font-semibold text-gray-900">Your website preview</h2>
        <p class="mt-1 text-sm text-gray-500">Open it, click around, and check every page. Then answer below.</p>
        <a href="{{ $order->preview_link }}" target="_blank" rel="noopener noreferrer" class="btn btn-primary mt-4">
            <x-icon name="external" class="h-4 w-4" /> Open the preview
        </a>
        <p class="mt-3 break-all text-xs text-gray-400">{{ $order->preview_link }}</p>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">

        {{-- 2. Approve --}}
        <div class="card border-t-4 border-t-green-500 p-6">
            <h2 class="font-semibold text-gray-900">I like it: approve</h2>
            <p class="mb-5 mt-1 text-sm text-gray-500">After you approve, you pay the remaining 70% ({{ number_format($order->finalAmount()) }} BDT) and we deliver the website.</p>
            @if ($order->hasUnfinishedTasks())
                {{-- The admin opened a task again after sending the preview --}}
                <p class="rounded-xl bg-amber-50 p-4 text-sm text-amber-900">Our team is still working on this website. You can approve it when the work is finished; we will tell you.</p>
            @else
            <form method="POST" action="{{ route('customer.orders.approve-preview', $order) }}"
                  onsubmit="return confirm('Approve the preview? You will then pay the remaining 70%.')">
                @csrf
                <label class="mb-5 flex items-start gap-3 rounded-xl bg-soft p-4 text-sm text-gray-700">
                    <input type="checkbox" name="portfolio_permission" value="1" class="mt-0.5 h-4 w-4 rounded border-gray-300">
                    <span>You may show this website in your public portfolio. <span class="text-gray-400">(optional)</span></span>
                </label>
                <button type="submit" class="btn btn-primary w-full"><x-icon name="check" class="h-4 w-4" /> Approve the preview</button>
            </form>
            @endif
        </div>

        {{-- 3. Request revisions --}}
        <div class="card border-t-4 border-t-amber-500 p-6">
            <h2 class="font-semibold text-gray-900">I want changes</h2>
            <p class="mb-5 mt-1 text-sm text-gray-500">Tell us what to change. Our team will fix it and send a new preview.</p>
            <form method="POST" action="{{ route('customer.orders.request-revision', $order) }}" novalidate>
                @csrf
                <x-form-textarea label="What should we change?" name="comments" rows="5" />
                <button type="submit" class="btn btn-outline w-full">Request revisions</button>
            </form>
        </div>
    </div>

    @if ($revisions->isNotEmpty())
        <div class="card mt-6 p-5 sm:p-6">
            <h2 class="font-semibold text-gray-900">Your earlier requests</h2>
            <ul class="mt-3 space-y-3 text-sm">
                @foreach ($revisions as $revision)
                    <li class="rounded-xl bg-soft p-4">
                        <p class="text-xs text-gray-400">{{ $revision->created_at->format('d M Y') }} · {{ $revision->status }}</p>
                        <p class="mt-1 whitespace-pre-line text-gray-700">{{ $revision->comments }}</p>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif
@endsection
