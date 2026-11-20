{{-- Team member's page: GET /team. The real task list comes in the Task feature. --}}
@extends('layouts.dashboard')

@section('title', 'My Tasks')

@section('content')
    <h1 class="mb-1 text-2xl font-bold text-gray-800">My Tasks</h1>
    <p class="text-gray-600">Hello {{ auth()->user()->name }}, tasks assigned to you will appear here.</p>
@endsection
