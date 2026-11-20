{{-- Admin dashboard: GET /admin. The numbers are filled in a later feature. --}}
@extends('layouts.dashboard')

@section('title', 'Admin Dashboard')

@section('content')
    <h1 class="mb-1 text-2xl font-bold text-gray-800">Admin Dashboard</h1>
    <p class="mb-4 text-gray-600">Logged in as {{ auth()->user()->name }}.</p>

    <div class="mb-6 flex flex-wrap gap-3">
        <a href="{{ route('admin.orders.index', ['status' => 'Pending']) }}" class="rounded-md bg-blue-600 px-5 py-2.5 font-semibold text-white hover:bg-blue-700">Review new orders</a>
        <a href="{{ route('admin.orders.index') }}" class="rounded-md border border-blue-600 bg-white px-5 py-2.5 font-semibold text-blue-600 hover:bg-blue-50">All orders</a>
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @foreach (['New orders', 'Active projects', 'Payments', 'Tasks to review'] as $card)
            <div class="rounded-lg bg-white p-5 shadow-sm">
                <p class="text-sm text-gray-500">{{ $card }}</p>
                <p class="mt-1 text-3xl font-bold text-gray-800">–</p>
            </div>
        @endforeach
    </div>
@endsection
