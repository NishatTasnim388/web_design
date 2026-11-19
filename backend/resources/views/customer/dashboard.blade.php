{{-- Customer dashboard: GET /customer --}}
@extends('layouts.dashboard')

@section('title', 'Dashboard')

@section('content')
    <h1 class="mb-1 text-2xl font-bold text-gray-800">Welcome, {{ auth()->user()->name }}</h1>
    <p class="mb-6 text-gray-600">Here you can place an order and follow your website project.</p>
    <div class="flex flex-wrap gap-3">
        <a href="{{ route('customer.orders.create') }}" class="rounded-md bg-blue-600 px-5 py-2.5 font-semibold text-white hover:bg-blue-700">Place a new order</a>
        <a href="{{ route('customer.orders.index') }}" class="rounded-md border border-blue-600 bg-white px-5 py-2.5 font-semibold text-blue-600 hover:bg-blue-50">My orders</a>
    </div>
@endsection
