{{--
    Messages from the Contact page: GET /admin/messages (Admin\ContactMessageController@index)
    $messages = all messages, unread first. "Mark read" and "Delete" are small forms (POST / DELETE).
--}}
@extends('layouts.dashboard')

@section('title', 'Messages')

@section('content')
    <div class="mb-6">
        <h1 class="page-title flex items-center gap-3"><x-page-icon name="inbox" color="amber" /> <span class="min-w-0">Messages</span></h1>
        <p class="page-subtitle">
            Messages from the Contact page.
            {{ $messages->where('is_read', false)->count() }} new, {{ $messages->count() }} in all.
        </p>
    </div>

    @forelse ($messages as $message)
        <div class="card mb-4 p-5 sm:p-6 {{ $message->is_read ? '' : 'border-l-4 border-l-amber-500' }}">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="font-semibold text-gray-900">{{ $message->name }}
                        @if (! $message->is_read)
                            <span class="ml-2 rounded-full bg-amber-100 px-2.5 py-1 text-xs font-semibold text-amber-800">New</span>
                        @endif
                    </p>
                    <p class="mt-1 text-sm text-gray-500">
                        <a href="mailto:{{ $message->email }}" class="hover:text-brand-700">{{ $message->email }}</a>
                        @if ($message->phone) · <a href="tel:{{ $message->phone }}" class="hover:text-brand-700">{{ $message->phone }}</a> @endif
                        · {{ $message->created_at->format('d M Y, H:i') }}
                    </p>
                </div>
                <div class="flex gap-2">
                    <form method="POST" action="{{ route('admin.messages.toggle', $message) }}">
                        @csrf
                        <button type="submit" class="btn btn-secondary">{{ $message->is_read ? 'Mark as new' : 'Mark as read' }}</button>
                    </form>
                    <form method="POST" action="{{ route('admin.messages.destroy', $message) }}" onsubmit="return confirm('Delete this message?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-secondary text-red-600">Delete</button>
                    </form>
                </div>
            </div>

            <p class="mt-4 whitespace-pre-line rounded-xl bg-soft p-4 text-sm leading-relaxed text-gray-700">{{ $message->message }}</p>
        </div>
    @empty
        <div class="card p-10 text-center">
            <x-icon name="inbox" class="mx-auto h-10 w-10 text-gray-300" />
            <p class="mt-3 text-gray-500">No messages yet.</p>
        </div>
    @endforelse
@endsection
