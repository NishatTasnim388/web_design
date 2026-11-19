{{--
    Admin Orders page: GET /admin/orders  (requirement 6.3)
    Admin\OrderController@index gives $orders, $status (the chosen filter) and $statuses (all 10).
--}}
@extends('layouts.dashboard')

@section('title', 'Orders')

@section('content')
    <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">Orders</h1>
            <p class="text-gray-600">Review new orders and follow every order's progress.</p>
        </div>

        {{-- Status filter: a GET form, so the choice goes into the address (?status=Pending).
             onchange="this.form.submit()" sends the form as soon as a status is chosen. --}}
        <form method="GET" action="{{ route('admin.orders.index') }}">
            <label class="text-sm text-gray-700">
                Status
                <select name="status" onchange="this.form.submit()" class="ml-1 rounded-md border border-gray-300 bg-white px-3 py-2">
                    <option value="">All orders</option>
                    @foreach ($statuses as $s)
                        <option value="{{ $s }}" @selected($status == $s)>{{ $s }}</option>
                    @endforeach
                </select>
            </label>
        </form>
    </div>

    @if ($orders->isEmpty())
        <p class="py-8 text-center text-gray-500">No orders found.</p>
    @else
        {{-- overflow-x-auto: on a phone the table scrolls sideways inside the box, not the whole page --}}
        <div class="overflow-x-auto rounded-lg bg-white shadow-sm">
            <table class="w-full min-w-[640px] text-left text-sm">
                <thead class="border-b bg-gray-50 text-gray-600">
                    <tr>
                        <th class="px-4 py-3">Order</th>
                        <th class="px-4 py-3">Customer</th>
                        <th class="px-4 py-3">Service</th>
                        <th class="px-4 py-3">Price</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($orders as $order)
                        <tr class="border-b last:border-0 hover:bg-gray-50">
                            <td class="px-4 py-3">
                                #{{ $order->id }}
                                <span class="block text-xs text-gray-500">{{ $order->created_at->format('Y-m-d') }}</span>
                            </td>
                            <td class="px-4 py-3">{{ $order->customer->name }}</td>
                            <td class="px-4 py-3">{{ $order->service->name }}</td>
                            <td class="px-4 py-3">
                                @if ($order->price)
                                    {{ number_format($order->price) }} BDT
                                @else
                                    -
                                @endif
                            </td>
                            <td class="px-4 py-3"><x-status-badge :order="$order" /></td>
                            <td class="px-4 py-3 text-right">
                                {{-- A Pending order needs a review; the others can only be viewed --}}
                                <a href="{{ route('admin.orders.show', $order) }}" class="font-semibold text-blue-600 hover:underline">
                                    {{ $order->status == 'Pending' ? 'Review' : 'View' }}
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection
