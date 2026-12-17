{{--
    Admin Orders page: GET /admin/orders  (requirement 6.3)
    Admin\OrderController@index gives $orders, $status (the chosen filter) and $statuses (all 10).
--}}
@extends('layouts.dashboard')

@section('title', 'Orders')

@section('content')
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="page-title flex items-center gap-3"><x-page-icon name="inbox" color="amber" /> <span class="min-w-0">Orders</span></h1>
            <p class="page-subtitle">Review new orders and follow every order's progress.</p>
        </div>

        {{-- Status filter: a GET form, so the choice goes into the address (?status=Pending).
             onchange="this.form.submit()" sends the form as soon as a status is chosen. --}}
        <form method="GET" action="{{ route('admin.orders.index') }}" class="flex items-center gap-2">
            <label for="status" class="text-sm font-medium text-gray-600">Status</label>
            <input type="hidden" name="q" value="{{ $q }}">
            <select id="status" name="status" onchange="this.form.submit()" class="form-field w-auto border-gray-300 py-2">
                <option value="">All orders</option>
                @foreach ($statuses as $s)
                    <option value="{{ $s }}" @selected($status == $s)>{{ $s }}</option>
                @endforeach
            </select>
        </form>
    </div>

    <div class="mb-4"><x-search-box :action="route('admin.orders.index')" :q="$q" placeholder="Order no, customer or service" :keep="['status' => $status]" /></div>

    <div id="live-results">
    {{-- Quick filter buttons for the most used statuses --}}
    <div class="mb-6 flex flex-wrap gap-2">
        @foreach (['' => 'All', 'Pending' => 'New', 'Offered' => 'Offered', 'Accepted' => 'Accepted', 'Advance Paid' => 'Advance Paid', 'Completed' => 'Completed'] as $value => $label)
            @if ($status == $value)
                <a href="{{ route('admin.orders.index', $value ? ['status' => $value] : []) }}" class="rounded-full bg-gray-900 px-3.5 py-1.5 text-sm font-medium text-white">{{ $label }}</a>
            @else
                <a href="{{ route('admin.orders.index', $value ? ['status' => $value] : []) }}" class="rounded-full border border-line bg-white px-3.5 py-1.5 text-sm font-medium text-gray-600 hover:border-gray-300 hover:text-gray-900">{{ $label }}</a>
            @endif
        @endforeach
    </div>

    @if ($orders->isEmpty())
        <div class="card px-6 py-16 text-center">
            <x-icon name="inbox" class="mx-auto h-10 w-10 text-gray-300" />
            <p class="mt-3 text-gray-500">No orders found.</p>
        </div>
    @else
        {{-- On a phone: one card per order (md:hidden). The table is shown from "md" screens up. --}}
        <div class="space-y-3 md:hidden">
            @foreach ($orders as $order)
                <a href="{{ route('admin.orders.show', $order) }}" class="card block p-4 {{ $order->statusAccent() }}">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-xs text-gray-400">#{{ $order->id }} · {{ $order->created_at->format('d M Y') }}</p>
                            <p class="mt-0.5 truncate font-semibold text-gray-900">{{ $order->customer->name }}</p>
                            <p class="truncate text-sm text-gray-500">{{ $order->service->name }}</p>
                        </div>
                        <x-status-badge :order="$order" />
                    </div>
                    <div class="mt-3 flex items-center justify-between border-t border-line pt-3 text-sm">
                        <span class="font-medium text-gray-900">{{ $order->price ? number_format($order->price) . ' BDT' : 'No price yet' }}</span>
                        <span class="inline-flex items-center gap-1 font-semibold text-brand-600">
                            {{ $order->status == 'Pending' ? 'Review' : 'View' }} <x-icon name="arrow-right" class="h-4 w-4" />
                        </span>
                    </div>
                </a>
            @endforeach
        </div>

        <div class="card hidden overflow-hidden md:block">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[780px] text-left text-sm">
                    <thead class="border-b border-line bg-tint text-xs uppercase tracking-wide text-gray-500">
                        <tr>
                            <th class="px-6 py-3 font-medium">Order</th>
                            <th class="px-6 py-3 font-medium">Customer</th>
                            <th class="px-6 py-3 font-medium">Service</th>
                            <th class="px-6 py-3 font-medium">Price</th>
                            <th class="px-6 py-3 font-medium">Status</th>
                            <th class="px-6 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($orders as $order)
                            {{-- Every cell except the buttons is a link to the order, so the whole row is clickable --}}
                            @php $orderUrl = route('admin.orders.show', $order); @endphp
                            <tr class="even:bg-soft hover:bg-brand-50">
                                <td class="p-0">
                                    <a href="{{ $orderUrl }}" class="block px-6 py-4">
                                        <span class="font-semibold text-gray-900">#{{ $order->id }}</span>
                                        <span class="block whitespace-nowrap text-xs text-gray-400">{{ $order->created_at->format('d M Y') }}</span>
                                    </a>
                                </td>
                                <td class="p-0">
                                    <a href="{{ $orderUrl }}" class="block px-6 py-4">
                                        <span class="font-medium text-gray-900">{{ $order->customer->name }}</span>
                                        <span class="block text-xs text-gray-400">{{ $order->customer->email }}</span>
                                    </a>
                                </td>
                                <td class="p-0 text-gray-600"><a href="{{ $orderUrl }}" class="block px-6 py-4">{{ $order->service->name }}</a></td>
                                <td class="whitespace-nowrap p-0 font-medium text-gray-900">
                                    <a href="{{ $orderUrl }}" class="block px-6 py-4">
                                        @if ($order->price)
                                            {{ number_format($order->price) }} BDT
                                        @else
                                            <span class="text-gray-400">-</span>
                                        @endif
                                    </a>
                                </td>
                                <td class="p-0"><a href="{{ $orderUrl }}" class="block px-6 py-4"><x-status-badge :order="$order" /></a></td>
                                <td class="px-6 py-4">
                                    <div class="flex items-center justify-end gap-2">
                                    {{-- A Pending order needs a review; the others can only be viewed --}}
                                    @if ($order->status == 'Pending')
                                        <a href="{{ route('admin.orders.show', $order) }}" class="btn btn-primary px-3 py-1.5 text-xs">Review</a>
                                    @else
                                        <a href="{{ route('admin.orders.show', $order) }}" class="btn btn-outline px-3 py-1.5 text-xs">View</a>
                                    @endif

                                    {{-- Delete only for Rejected / Cancelled orders (see Order::DELETABLE_STATUSES) --}}
                                    @if ($order->canBeDeleted())
                                        <form method="POST" action="{{ route('admin.orders.destroy', $order) }}"
                                              onsubmit="return confirm(@js('Delete order #' . $order->id . '? This cannot be undone.'))">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn px-3 py-1.5 text-xs border border-red-200 text-red-600 hover:bg-red-50">Delete</button>
                                        </form>
                                    @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
    </div>
@endsection
