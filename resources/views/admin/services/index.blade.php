{{-- Services of the company: GET /admin/services (Admin\ServiceController@index gives $services) --}}
@extends('layouts.dashboard')

@section('title', 'Services')

@section('content')
    <div class="mb-6 flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="page-title flex items-center gap-3"><x-page-icon name="briefcase" color="brand" /> <span class="min-w-0">Services</span></h1>
            <p class="page-subtitle">What customers can order, and the live websites we show.</p>
        </div>
        <a href="{{ route('admin.services.create') }}" class="btn btn-primary"><x-icon name="plus" class="h-4 w-4" /> Add a service</a>
    </div>

    <div class="card overflow-x-auto">
        <table class="w-full min-w-[640px] text-left text-sm">
            <thead class="border-b border-line bg-tint text-xs uppercase tracking-wide text-gray-500">
                <tr>
                    <th class="px-5 py-3 font-medium">Name</th>
                    <th class="px-5 py-3 font-medium">Live website</th>
                    <th class="px-5 py-3 font-medium">Orders</th>
                    <th class="px-5 py-3 font-medium">Status</th>
                    <th class="px-5 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @foreach ($services as $service)
                    <tr class="even:bg-soft">
                        <td class="px-5 py-3 font-semibold text-gray-900">{{ $service->name }}</td>
                        <td class="px-5 py-3 text-gray-500">{{ $service->demo_url ? ($service->demo_category ?: 'Yes') : '-' }}</td>
                        <td class="px-5 py-3">{{ $service->orders_count }}</td>
                        <td class="px-5 py-3">
                            <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $service->is_active ? 'bg-green-50 text-green-700' : 'bg-gray-100 text-gray-600' }}">{{ $service->is_active ? 'Shown' : 'Hidden' }}</span>
                        </td>
                        <td class="px-5 py-3">
                            <div class="flex justify-end gap-2">
                                <a href="{{ route('admin.services.edit', $service) }}" class="btn btn-outline px-3 py-1.5 text-xs">Edit</a>
                                <form method="POST" action="{{ route('admin.services.toggle', $service) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-outline px-3 py-1.5 text-xs">{{ $service->is_active ? 'Hide' : 'Show' }}</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endsection
