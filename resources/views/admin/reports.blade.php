{{-- Reports: GET /admin/reports (Admin\ReportController@index). The bars are plain HTML: width = the value in proportion to the biggest one. --}}
@extends('layouts.dashboard')

@section('title', 'Reports')

@section('content')
    <div class="mb-6">
        <h1 class="page-title flex items-center gap-3"><x-page-icon name="chart" color="emerald" /> <span class="min-w-0">Reports</span></h1>
        <p class="page-subtitle">Money, orders and services at a glance. Only payments with status Paid are counted.</p>
    </div>

    <div class="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ([
            ['Money received', number_format($totalIncome).' BDT', 'All time'],
            ['This month', number_format($thisMonthIncome).' BDT', now()->format('F Y')],
            ['Still to be paid', number_format($outstanding).' BDT', 'From running orders'],
            ['Orders', $completedCount.' / '.$orderCount, 'Delivered / all'],
        ] as $box)
            <div class="card p-5">
                <p class="text-xs font-semibold uppercase tracking-wide text-gray-400">{{ $box[0] }}</p>
                <p class="mt-2 text-2xl font-bold text-gray-900">{{ $box[1] }}</p>
                <p class="mt-1 text-xs text-gray-500">{{ $box[2] }}</p>
            </div>
        @endforeach
    </div>

    <div class="mb-6 grid gap-6 lg:grid-cols-2">
        <div class="card p-6">
            <h2 class="font-semibold text-gray-900">Money received, last 6 months</h2>
            <ul class="mt-5 space-y-3">
                @foreach ($months as $month)
                    <li>
                        <div class="flex justify-between text-sm"><span class="text-gray-600">{{ $month['label'] }}</span><span class="font-semibold text-gray-900">{{ number_format($month['income']) }} BDT</span></div>
                        <div class="mt-1 h-3 rounded-full bg-soft"><div class="h-3 rounded-full bg-brand-600" style="width: {{ round($month['income'] / $maxIncome * 100) }}%"></div></div>
                    </li>
                @endforeach
            </ul>
        </div>

        <div class="card p-6">
            <h2 class="font-semibold text-gray-900">Orders placed, last 6 months</h2>
            <ul class="mt-5 space-y-3">
                @foreach ($months as $month)
                    <li>
                        <div class="flex justify-between text-sm"><span class="text-gray-600">{{ $month['label'] }}</span><span class="font-semibold text-gray-900">{{ $month['orders'] }}</span></div>
                        <div class="mt-1 h-3 rounded-full bg-soft"><div class="h-3 rounded-full bg-amber-500" style="width: {{ round($month['orders'] / $maxOrders * 100) }}%"></div></div>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <div class="card p-6">
            <h2 class="font-semibold text-gray-900">Orders by status</h2>
            @if (empty($byStatus))
                <p class="mt-4 text-sm text-gray-400">No orders yet.</p>
            @else
                <ul class="mt-4 divide-y divide-line text-sm">
                    @foreach ($byStatus as $status => $count)
                        <li class="flex justify-between py-2"><span class="text-gray-600">{{ $status }}</span><span class="font-semibold text-gray-900">{{ $count }}</span></li>
                    @endforeach
                </ul>
            @endif
        </div>

        <div class="card p-6">
            <h2 class="font-semibold text-gray-900">Most ordered services</h2>
            @if ($topServices->isEmpty())
                <p class="mt-4 text-sm text-gray-400">No orders yet.</p>
            @else
                <ul class="mt-4 divide-y divide-line text-sm">
                    @foreach ($topServices as $service)
                        <li class="flex justify-between py-2"><span class="text-gray-600">{{ $service['name'] }}</span><span class="font-semibold text-gray-900">{{ $service['orders'] }} orders</span></li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>
@endsection
