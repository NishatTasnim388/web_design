{{--
    One order for the admin: GET /admin/orders/{id}
    A Pending order also shows the two review forms: Approve (price + deadline) and Reject (reason).
    The rules are in app/Http/Requests/Admin/ApproveOrderRequest.php and RejectOrderRequest.php
--}}
@extends('layouts.dashboard')

@section('title', 'Order #' . $order->id)

@section('content')
    {{-- Invoice: only when the order has a price --}}
    @if ($order->price && ! in_array($order->status, ['Rejected', 'Cancelled']))
        <div class="mb-3 flex justify-end">
            <a href="{{ route('orders.invoice', $order) }}" target="_blank" class="btn btn-outline px-3 py-1.5 text-xs">Invoice (print / PDF)</a>
        </div>
    @endif

    <a href="{{ route('admin.orders.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-gray-500 hover:text-gray-900">
        <x-icon name="arrow-left" class="h-4 w-4" /> All orders
    </a>

    <div class="mb-6 mt-3 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="page-title flex items-center gap-3"><x-page-icon name="clipboard" color="brand" /> <span class="min-w-0">Order #{{ $order->id }}</span></h1>
            <p class="page-subtitle">{{ $order->service->name }} · placed {{ $order->created_at->format('d M Y') }}</p>
        </div>
        <div class="flex items-center gap-3">
            <x-status-badge :order="$order" />

            {{-- Delete only for Rejected / Cancelled orders (see Order::DELETABLE_STATUSES) --}}
            @if ($order->canBeDeleted())
                <form method="POST" action="{{ route('admin.orders.destroy', $order) }}"
                      onsubmit="return confirm('Delete order #{{ $order->id }}? This cannot be undone.')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn px-3 py-1.5 text-sm border border-red-200 text-red-600 hover:bg-red-50">
                        Delete order
                    </button>
                </form>
            @endif
        </div>
    </div>

    <div class="card mb-6 p-6">
        <x-order-progress :order="$order" />
    </div>

    {{-- The next step for this order, with a button that jumps to the right form (App\Support\NextSteps::forOrder) --}}
    @php $next = \App\Support\NextSteps::forOrder($order); @endphp
    @if ($next)
        <div class="mb-6 flex flex-wrap items-center justify-between gap-3 rounded-2xl border p-4 sm:p-5 {{ $next['waiting'] ? 'border-line bg-soft' : 'border-amber-300 bg-amber-50' }}">
            <div class="flex min-w-0 items-center gap-3">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full {{ $next['waiting'] ? 'bg-white text-gray-400' : 'bg-amber-400 text-white' }}"><x-icon :name="$next['icon']" class="h-5 w-5" /></span>
                <div class="min-w-0">
                    <p class="text-xs font-semibold uppercase tracking-wide {{ $next['waiting'] ? 'text-gray-400' : 'text-amber-700' }}">Next step</p>
                    <p class="font-semibold text-gray-900">{{ $next['text'] }}</p>
                    @if ($next['detail'])
                        <p class="text-sm text-gray-600">{{ $next['detail'] }}</p>
                    @endif
                </div>
            </div>
            @if ($next['button'])
                <a href="{{ $next['link'] }}" class="btn {{ $next['waiting'] ? 'btn-outline' : 'btn-primary' }}">{{ $next['button'] }} <x-icon name="arrow-right" class="h-4 w-4" /></a>
            @endif
        </div>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">

        {{-- 1. Order details --}}
        <div class="card min-w-0 p-6 lg:col-span-2">
            <h2 class="font-semibold text-gray-900">Requirements</h2>
            <p class="mt-2 whitespace-pre-line leading-relaxed text-gray-600">{{ $order->requirementsText() }}</p>

            @if ($order->reference_links)
                <h3 class="mt-6 text-sm font-semibold text-gray-900">Reference links</h3>
                <p class="mt-1 whitespace-pre-line break-words text-sm text-gray-600">{{ $order->reference_links }}</p>
            @endif

            <h3 class="mb-3 mt-6 text-sm font-semibold text-gray-900">Attachments from the customer</h3>
            <x-attachment-list :attachments="$order->attachments" />

            {{-- The AI assistant chat, if the customer used it (requirement 6.10) --}}
            @if ($order->aiConversation)
                <details class="mt-6 rounded-xl border border-line bg-soft p-4">
                    <summary class="cursor-pointer text-sm font-semibold text-gray-900">AI assistant conversation</summary>
                    @if ($order->aiConversation->summary)
                        <p class="mt-3 text-xs font-semibold uppercase tracking-wide text-gray-500">Summary by the AI</p>
                        <p class="mt-1 whitespace-pre-line text-sm text-gray-700">{{ $order->aiConversation->summary }}</p>
                    @endif
                    <div class="mt-3 space-y-2">
                        @foreach ($order->aiConversation->messages as $message)
                            <p class="text-sm {{ $message['role'] == 'user' ? 'text-gray-900' : 'text-gray-500' }}">
                                <strong>{{ $message['role'] == 'user' ? 'Customer' : 'AI' }}:</strong> {{ $message['content'] }}
                            </p>
                        @endforeach
                    </div>
                </details>
            @endif

            @if ($order->rejection_reason)
                <div class="mt-6 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800">
                    <strong>Rejection reason:</strong> {{ $order->rejection_reason }}
                </div>
            @endif
        </div>

        {{-- 2. Customer and offer --}}
        <div class="card h-fit border-t-4 border-t-sky-500 p-6">
            <div class="flex items-center gap-3">
                <span class="flex h-11 w-11 items-center justify-center rounded-full bg-brand-100 font-bold text-brand-700">
                    {{ strtoupper(substr($order->customer->name, 0, 1)) }}
                </span>
                <div class="min-w-0">
                    <p class="truncate font-semibold text-gray-900">{{ $order->customer->name }}</p>
                    <p class="text-sm text-gray-500">Customer</p>
                </div>
            </div>
            <ul class="mt-5 space-y-2 text-sm text-gray-600">
                <li class="flex items-center gap-2"><x-icon name="mail" class="h-4 w-4 text-gray-400" /> <span class="truncate">{{ $order->customer->email }}</span></li>
                <li class="flex items-center gap-2"><x-icon name="phone" class="h-4 w-4 text-gray-400" /> {{ $order->customer->phone }}</li>
            </ul>

            <dl class="mt-6 space-y-5 border-t border-line pt-6">
                <x-info-item label="Budget idea" :value="$order->budget_idea ?: '-'" />
                @if ($order->price)
                    <x-info-item label="Price" :value="number_format($order->price) . ' BDT'" />
                    <x-info-item label="Deadline" :value="$order->deadline?->format('d M Y') ?? 'Not set yet'" />
                @endif
            </dl>

            {{-- Project (plan Day 28): open it, or start it once the 30% advance is paid --}}
            <div id="project" class="mt-6 scroll-mt-24 border-t border-line pt-6">
                <p class="text-xs font-medium uppercase tracking-wide text-gray-400">Project</p>
                @if ($order->project)
                    <a href="{{ route('admin.projects.show', $order->project) }}" class="btn btn-outline mt-3 w-full">
                        <x-icon name="briefcase" class="h-4 w-4" /> Open project
                    </a>
                @elseif ($order->canStartProject())
                    <form method="POST" action="{{ route('admin.projects.store', $order) }}" class="mt-3">
                        @csrf
                        <button type="submit" class="btn btn-primary w-full"><x-icon name="plus" class="h-4 w-4" /> Start project</button>
                    </form>
                @else
                    <p class="mt-1 text-sm text-gray-500">A project can be started after the 30% advance is paid.</p>
                @endif
            </div>
        </div>
    </div>

    {{-- Short history of what happened in this order (plan Day 37) --}}
    {{-- Cash payments: the customer says "I pay by hand". The admin confirms when the money is received. --}}
    @php $cashWaiting = $order->payments()->where('method', 'cash')->where('status', 'Pending')->orderBy('id')->get()->filter(fn ($p) => $p->isStillNeeded()); @endphp
    @foreach ($cashWaiting as $payment)
        <div id="cash" class="card mt-6 scroll-mt-24 border-l-4 border-l-amber-500 p-5 sm:p-6">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <p class="font-semibold text-gray-900">Cash payment waiting for you</p>
                    <p class="mt-1 text-sm text-gray-600">
                        The customer will pay <strong>{{ number_format($payment->amount) }} BDT</strong> by hand
                        (<span class="capitalize">{{ $payment->type }}</span> payment). Confirm it only after you have received the money.
                    </p>
                </div>
                {{-- Opens a confirm box in the middle of the page: the payment is marked Paid only after "Yes, I received it" --}}
                <x-confirm-button :action="route('admin.payments.confirm', $payment)" label="Confirm cash received"
                                  title="Confirm cash payment"
                                  :message="'Did you receive ' . number_format($payment->amount) . ' BDT in cash from ' . $order->customer->name . '? Confirm only after you have the money. The order will move on and a receipt will be created.'"
                                  confirm="Yes, I received it" />
            </div>
        </div>
    @endforeach

    {{-- Paid payments with their receipts --}}
    @php $paidPayments = $order->payments()->where('status', 'Paid')->orderBy('id')->get(); @endphp
    @if ($paidPayments->isNotEmpty())
        <div class="card mt-6 p-5 sm:p-6">
            <h2 class="font-semibold text-gray-900">Payments received</h2>
            <ul class="mt-3 divide-y divide-line text-sm">
                @foreach ($paidPayments as $payment)
                    <li class="flex items-center justify-between gap-3 py-2">
                        <span><span class="font-semibold text-gray-900">{{ number_format($payment->amount) }} BDT</span>
                            <span class="text-gray-500"><span class="capitalize">· {{ $payment->type }}</span> · {{ $payment->methodLabel() }} · {{ $payment->paid_at->format('d M Y') }}</span></span>
                        <a href="{{ route('payments.receipt', $payment) }}" target="_blank" class="font-semibold text-brand-600 hover:text-brand-700">Receipt</a>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($order->review)
        <div class="card mt-6 p-5 sm:p-6">
            <h2 class="font-semibold text-gray-900">Customer review</h2>
            <x-stars :rating="$order->review->rating" class="mt-2 block text-xl" />
            @if ($order->review->comment)
                <p class="mt-2 whitespace-pre-line text-sm text-gray-700">{{ $order->review->comment }}</p>
            @endif
            <p class="mt-2 text-xs text-gray-500">{{ $order->review->is_public ? 'The customer allows it on the website (first name only).' : 'Not for the website.' }}</p>
        </div>
    @endif

    <x-order-messages :order="$order" class="mt-6" />

    <x-activity-history :order="$order" class="mt-6" />

    {{-- Delivery (plan Day 35): the form appears only when the 70% is paid; a delivered order shows its link --}}
    @if ($order->canBeDelivered())
        <div id="deliver" class="card mt-6 scroll-mt-24 border-t-4 border-t-green-500 p-6">
            <h2 class="font-semibold text-gray-900">Deliver the website</h2>
            <p class="mb-5 mt-1 text-sm text-gray-500">The full payment is received. Add the link to the final website or the project files.</p>
            <form method="POST" action="{{ route('admin.orders.deliver', $order) }}" novalidate class="grid items-start gap-x-4 sm:grid-cols-[1fr_auto]">
                @csrf
                <x-form-input label="Delivery link" name="delivery_link" type="url" placeholder="https://drive.google.com/..." />
                <button type="submit" class="btn btn-primary w-full sm:mt-7 sm:w-auto">Deliver to customer</button>
            </form>
        </div>
    @elseif ($order->status == 'Fully Paid' && $order->hasUnfinishedTasks())
        <p class="mt-6 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">Everything is paid, but some tasks are not approved yet. <a href="{{ route('admin.projects.show', $order->project) }}" class="font-semibold underline">Finish them in the project</a>, then deliver the website here.</p>
    @elseif ($order->status == 'Completed' && $order->delivery_link)
        <div class="mt-6 rounded-xl border border-green-200 bg-green-50 p-4 text-sm text-green-900">
            Delivered: <a href="{{ $order->delivery_link }}" target="_blank" rel="noopener noreferrer" class="break-all font-semibold underline">{{ $order->delivery_link }}</a>
            {{-- Portfolio (plan Day 38) --}}
            <p class="mt-2">
                @if ($order->portfolioItem)
                    This project is on the public portfolio.
                @elseif ($order->canBeAddedToPortfolio())
                    The customer allowed it. <a href="{{ route('admin.portfolio.index') }}" class="font-semibold underline">Add it to the portfolio</a>.
                @else
                    The customer did not allow this project in the portfolio.
                @endif
            </p>
        </div>
    @elseif (in_array($order->status, ['Advance Paid', 'Preview Sent', 'Preview Approved']))
        <p class="mt-6 rounded-xl bg-soft p-4 text-sm text-gray-600">Delivery opens after the customer approves the preview and the 70% payment is received.</p>
    @endif

    {{-- 3. The review forms: only while the order is Pending (same rule as the controller) --}}
    @if ($order->status == 'Pending')
        <h2 id="review" class="mb-4 mt-10 scroll-mt-24 text-lg font-semibold text-gray-900">Review this order</h2>
        <div class="grid gap-6 lg:grid-cols-2">

            {{-- Approve: price + deadline --}}
            <div class="card border-t-4 border-t-brand-500 p-6">
                <div class="mb-5 flex items-center gap-3">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-brand-100 text-brand-700"><x-icon name="check-circle" /></span>
                    <div>
                        <h3 class="font-semibold text-gray-900">Approve and send an offer</h3>
                        <p class="text-sm text-gray-500">The customer can then accept or decline.</p>
                    </div>
                </div>
                <form method="POST" action="{{ route('admin.orders.approve', $order) }}" novalidate>
                    @csrf
                    <div class="grid gap-x-4 sm:grid-cols-2">
                        <x-form-input label="Price (BDT)" name="price" type="number" min="1" placeholder="25000" />
                        {{-- min = tomorrow: the date picker does not allow today or an earlier day --}}
                        <x-form-input label="Deadline" name="deadline" type="date" :min="now()->addDay()->format('Y-m-d')" />
                    </div>

                    {{-- app.js fills this line while the admin types the price --}}
                    <p id="split-preview" class="mb-5 hidden rounded-lg bg-brand-50 p-3 text-sm text-brand-800"></p>

                    <button type="submit" class="btn btn-primary w-full">Send offer to customer</button>
                </form>
            </div>

            {{-- Reject: a reason the customer will see --}}
            <div class="card border-t-4 border-t-red-400 p-6">
                <div class="mb-5 flex items-center gap-3">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-red-50 text-red-600"><x-icon name="x-circle" /></span>
                    <div>
                        <h3 class="font-semibold text-gray-900">Reject this order</h3>
                        <p class="text-sm text-gray-500">The customer will see your reason.</p>
                    </div>
                </div>
                <form method="POST" action="{{ route('admin.orders.reject', $order) }}" novalidate
                      onsubmit="return confirm('Reject this order? The customer will see your reason.')">
                    @csrf
                    <x-form-textarea label="Reason for rejection" name="rejection_reason" rows="4" />
                    <button type="submit" class="btn btn-danger w-full">Reject order</button>
                </form>
            </div>

        </div>
    @endif
@endsection
