{{--
    AI Order Assistant: GET /customer/assistant  (requirement 6.10, optional)
    AssistantController@show gives $available, $messages, $hasSummary, $left.
    The customer can always skip this page and use the normal Place Order form.
--}}
@extends('layouts.dashboard')
@section('title', 'AI Order Assistant')
@section('content')
    <div class="mb-6">
        <h1 class="page-title flex items-center gap-3"><x-page-icon name="info" color="brand" /> <span class="min-w-0">AI Order Assistant</span></h1>
        <p class="page-subtitle">Tell the assistant about your website. It asks questions and prepares your order form.</p>
    </div>

    {{-- Privacy notice: the customer must know this is an AI and where the text goes --}}
    <div class="mb-6 rounded-xl border border-amber-200 bg-amber-50 p-3 text-sm text-amber-800">
        This assistant is an <strong>AI</strong>. What you write is sent to an external AI service (Google Gemini), which may use it to improve its products. Do not write passwords or private details. It cannot give a price or a deadline and it does not place the order:
        you check and send the order yourself, and only our admin sets the price.
    </div>

    @if (! $available)
        <div class="card p-6 text-center text-gray-600">
            The assistant is not available now.
            <a href="{{ route('customer.orders.create') }}" class="btn btn-primary mt-4">Fill in the order form</a>
        </div>
    @else
        <div class="card p-6">
            {{-- The chat so far --}}
            <div class="space-y-3">
                @forelse ($messages as $message)
                    @if ($message['role'] == 'user')
                        <div class="ml-auto max-w-[85%] rounded-xl bg-brand-600 p-3 text-sm text-white">{{ $message['content'] }}</div>
                    @else
                        <div class="mr-auto max-w-[85%] rounded-xl bg-soft p-3 text-sm text-gray-800">
                            <p class="whitespace-pre-line">{{ $message['content'] }}</p>
                            @if (! empty($message['service']))
                                <p class="mt-2 text-xs font-semibold text-brand-700">Suggested service: {{ $message['service'] }}</p>
                            @endif
                        </div>
                    @endif
                @empty
                    <p class="text-sm text-gray-500">Example: "I want an online shop for my clothes, with bKash payment and about 50 products."</p>
                @endforelse
            </div>

            {{-- Send a message --}}
            <form method="POST" action="{{ route('customer.assistant.send') }}" class="mt-6" novalidate>
                @csrf
                <textarea name="message" rows="3" maxlength="1000" placeholder="Write your message here..."
                    class="form-field {{ $errors->has('message') ? 'border-red-400 bg-red-50/40' : 'border-gray-300' }}">{{ old('message') }}</textarea>
                @error('message')
                    <p class="form-error">{{ $message }}</p>
                @enderror
                <div class="mt-3 flex flex-wrap items-center justify-between gap-3">
                    <span class="text-xs text-gray-400">{{ max(0, $left) }} messages left today</span>
                    <button type="submit" class="btn btn-primary">Send</button>
                </div>
            </form>

            {{-- When the assistant has written a summary, the customer can open the order form with it --}}
            @if ($hasSummary)
                <form method="POST" action="{{ route('customer.assistant.use') }}" class="mt-4 border-t border-line pt-4">
                    @csrf
                    <button type="submit" class="btn btn-primary w-full">Use this in my order form</button>
                    <p class="mt-2 text-xs text-gray-500">You can change everything in the form before you place the order.</p>
                </form>
            @endif
        </div>
    @endif

    <p class="mt-4 text-center text-sm text-gray-500">
        Do not want help? <a href="{{ route('customer.orders.create') }}" class="font-medium text-brand-700 hover:underline">Fill in the order form yourself</a>
    </p>
@endsection
