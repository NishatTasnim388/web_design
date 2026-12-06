{{--
    The 11 workflow stages of an order, with a tick for every finished stage.
    Use:  <x-workflow-tracker :order="$order" />
    Order::workflowStage() says where the order is now (see app/Models/Order.php).
    A Rejected or Cancelled order has left the path, so a short message is shown instead.
--}}
@props(['order'])

@php
    $current = $order->workflowStage();
@endphp

@if ($current == 0)
    <p class="rounded-xl bg-soft p-3 text-sm text-gray-600">This order is {{ strtolower($order->status) }}, so it will not go further.</p>
@else
    <ol class="grid grid-cols-3 gap-2 sm:grid-cols-4 lg:grid-cols-6 xl:grid-cols-11">
        @foreach (\App\Models\Order::WORKFLOW_STAGES as $number => $name)
            @php
                $done = $number < $current;
                $now = $number == $current;
            @endphp
            <li class="flex flex-col items-center rounded-lg px-1 py-2 text-center {{ $now ? 'bg-brand-50 ring-1 ring-brand-200' : '' }}">
                @if ($done)
                    <span class="flex h-6 w-6 items-center justify-center rounded-full bg-brand-600 text-white"><x-icon name="check" class="h-3.5 w-3.5" /></span>
                @elseif ($now)
                    <span class="flex h-6 w-6 items-center justify-center rounded-full bg-white ring-4 ring-brand-200"><span class="h-2 w-2 rounded-full bg-brand-600"></span></span>
                @else
                    <span class="flex h-6 w-6 items-center justify-center rounded-full border-2 border-line bg-white text-[10px] font-semibold text-gray-400">{{ $number }}</span>
                @endif
                <span class="mt-1.5 text-[11px] leading-tight {{ $now ? 'font-semibold text-gray-900' : 'text-gray-500' }}">{{ $name }}</span>
            </li>
        @endforeach
    </ol>
@endif
