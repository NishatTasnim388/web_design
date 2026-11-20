{{--
    Progress tracker: shows how far an order has come on the normal path.
    Use:  <x-order-progress :order="$order" />
    A Rejected or Cancelled order has left the path, so a short message is shown instead.
--}}
@props(['order'])

@php
    // The normal path of an order (the State Machine), with a short name for each step
    $steps = [
        'Pending' => 'Order placed',
        'Offered' => 'Offer sent',
        'Accepted' => 'Offer accepted',
        'Advance Paid' => '30% paid',
        'Preview Sent' => 'Preview ready',
        'Preview Approved' => 'Preview approved',
        'Fully Paid' => '70% paid',
        'Completed' => 'Delivered',
    ];
    $names = array_keys($steps);
    $current = array_search($order->status, $names); // position of the order's status, or false

    // A completed order has finished every step, so all of them get a tick.
    if ($order->status == 'Completed') {
        $current = count($names);
    }
@endphp

@if ($current === false)
    <div class="flex items-center gap-3 rounded-xl bg-gray-50 p-4 text-sm text-gray-600">
        <x-icon name="x-circle" class="h-5 w-5 text-gray-400" />
        This order is {{ strtolower($order->status) }}, so it will not go further.
    </div>
@else
    <ol class="grid grid-cols-4 gap-y-6 md:grid-cols-8">
        @foreach ($steps as $status => $label)
            @php
                $done = $loop->index < $current;
                $now = $loop->index == $current;
            @endphp
            <li class="relative flex flex-col items-center text-center">
                {{-- Line to the next step. On a phone there are 2 rows of 4, so step 4 has no line. --}}
                @if (! $loop->last)
                    <span class="absolute left-1/2 top-4 h-0.5 w-full {{ $done ? 'bg-brand-500' : 'bg-gray-200' }} {{ $loop->iteration == 4 ? 'hidden md:block' : '' }}"></span>
                @endif

                @if ($done)
                    <span class="relative flex h-8 w-8 items-center justify-center rounded-full bg-brand-600 text-white">
                        <x-icon name="check" class="h-4 w-4" />
                    </span>
                @elseif ($now)
                    <span class="relative flex h-8 w-8 items-center justify-center rounded-full bg-white text-sm font-bold text-brand-700 ring-4 ring-brand-200">
                        <span class="h-2.5 w-2.5 rounded-full bg-brand-600"></span>
                    </span>
                @else
                    <span class="relative flex h-8 w-8 items-center justify-center rounded-full border-2 border-gray-200 bg-white text-xs font-semibold text-gray-400">
                        {{ $loop->iteration }}
                    </span>
                @endif

                <span class="mt-2 px-1 text-xs {{ $now ? 'font-semibold text-gray-900' : 'text-gray-500' }}">{{ $label }}</span>
            </li>
        @endforeach
    </ol>
@endif
