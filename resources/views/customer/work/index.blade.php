{{--
    Work to check: GET /customer/work  (Customer\WorkController@checks)
    Every piece of work we showed the customer, from all orders. Waiting for an answer first.
--}}
@extends('layouts.dashboard')

@section('title', 'Work to check')

@section('content')
    @php $waiting = $updates->where('status', 'Waiting')->count(); @endphp
    <div class="mb-6">
        <h1 class="page-title flex items-center gap-3"><x-page-icon name="globe" color="sky" /> <span class="min-w-0">Work to check</span></h1>
        <p class="page-subtitle">
            Parts of your website that are ready for you to look at. Tell us if it looks good, or what should change.
            @if ($waiting > 0)
                <strong class="text-amber-700">{{ $waiting }} {{ $waiting == 1 ? 'is' : 'are' }} waiting for your answer.</strong>
            @endif
        </p>
    </div>

    <div class="max-w-3xl space-y-6">
        @forelse ($updates as $update)
            <div id="update-{{ $update->id }}" class="scroll-mt-24">
                <p class="mb-1.5 text-sm text-gray-500">
                    <a href="{{ route('customer.orders.show', $update->task->project->order_id) }}" class="font-semibold text-brand-600 hover:text-brand-700">Order #{{ $update->task->project->order_id }}</a>
                    · {{ $update->task->project->order->service->name }}
                </p>
                <x-work-update :update="$update" />
            </div>
        @empty
            <div class="card px-6 py-14 text-center">
                <x-icon name="globe" class="mx-auto h-10 w-10 text-gray-300" />
                <p class="mt-3 font-medium text-gray-700">Nothing to check yet</p>
                <p class="mt-1 text-sm text-gray-500">When a part of your website is ready (for example the design), it shows up here for you to look at.</p>
            </div>
        @endforelse
    </div>
@endsection
