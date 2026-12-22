{{-- Notifications of the admin and the customer: GET /notifications --}}
@extends('layouts.dashboard')

@section('title', 'Notifications')

@section('content')
    <h1 class="page-title mb-6 flex items-center gap-3"><x-page-icon name="bell" color="pink" /> <span>Notifications</span></h1>

    @forelse ($alerts as $alert)
        <a href="{{ $alert->link }}"
           class="card mb-3 flex max-w-3xl items-start gap-3 p-4 transition hover:shadow-lg {{ $alert->is_read ? '' : 'ring-4 ring-amber-300' }}">
            <x-icon name="bell" class="mt-0.5 h-5 w-5 shrink-0 text-brand-600" />
            <span class="min-w-0 flex-1">
                <span class="block text-sm {{ $alert->is_read ? 'text-gray-600' : 'font-semibold text-gray-900' }}">{{ $alert->message }}</span>
                <span class="text-xs text-gray-400">{{ $alert->created_at->diffForHumans() }}</span>
            </span>
            @unless ($alert->is_read)
                <span class="rounded-full bg-red-600 px-2 py-0.5 text-[11px] font-bold text-white">NEW</span>
            @endunless
        </a>
    @empty
        <div class="card max-w-3xl px-6 py-16 text-center text-gray-500">No notifications yet.</div>
    @endforelse
@endsection
