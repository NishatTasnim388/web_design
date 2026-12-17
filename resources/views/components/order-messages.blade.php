{{--
    The conversation of an order, with a box to write a new message.
    Use:  <x-order-messages :order="$order" />
    Everyone who may see the order (customer, admin, the team members of the order) sees and writes here.
--}}
@props(['order'])

@php
    $messages = $order->messages()->with('author')->orderBy('id')->get();
    $roleNames = ['customer' => 'Customer', 'admin' => 'Admin', 'team_member' => 'Team'];
@endphp

<div {{ $attributes->merge(['class' => 'card p-5 sm:p-6']) }}>
    <h2 class="font-semibold text-gray-900">Messages <span class="text-sm font-normal text-gray-400">(optional)</span></h2>
    <p class="mt-1 text-sm text-gray-500">Ask a question or give an answer about this order. You do not have to write anything.</p>

    @if ($messages->isEmpty())
        <p class="mt-4 text-sm text-gray-400">No messages yet.</p>
    @else
        <ul class="mt-4 max-h-96 space-y-3 overflow-y-auto pr-1">
            @foreach ($messages as $message)
                @php $mine = $message->user_id == auth()->id(); @endphp
                <li class="flex {{ $mine ? 'justify-end' : 'justify-start' }}">
                    <div class="max-w-[85%] rounded-2xl px-4 py-2.5 text-sm {{ $mine ? 'bg-brand-600 text-white' : 'bg-soft text-gray-700' }}">
                        <p class="text-xs font-semibold {{ $mine ? 'text-blue-100' : 'text-gray-500' }}">
                            {{ $message->author->name }} · {{ $roleNames[$message->author->role] ?? '' }}
                        </p>
                        <p class="mt-1 whitespace-pre-line break-words">{{ $message->body }}</p>
                        <p class="mt-1 text-[0.7rem] {{ $mine ? 'text-blue-200' : 'text-gray-400' }}">{{ $message->created_at->format('d M, H:i') }}</p>
                    </div>
                </li>
            @endforeach
        </ul>
    @endif

    <form method="POST" action="{{ route('orders.messages.store', $order) }}" class="mt-5" novalidate>
        @csrf
        <textarea name="body" rows="3" placeholder="Write a message (optional)..." class="form-field {{ $errors->has('body') ? 'border-red-400 bg-red-50/40' : 'border-gray-300' }}">{{ old('body') }}</textarea>
        @error('body')
            <p class="form-error">{{ $message }}</p>
        @enderror
        <button type="submit" class="btn btn-primary mt-3">Send</button>
    </form>
</div>
