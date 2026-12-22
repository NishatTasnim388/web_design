{{--
    One piece of work the admin showed to the customer, with the customer's answer and the replies.
    Use:  <x-work-update :update="$update" />
    The same card is used on the customer's order page, the admin's project page and the team member's task page.
    What the reader can do depends on who is reading:
      customer      "Looks good" / "Changes needed" (while waiting), reply
      admin         "Send the changes to <member>" (after "Changes needed"), reply
      team member   reply
    The customer sees "WebDesign Co. team" instead of our people's names.
--}}
@props(['update'])

@php
    $reader = auth()->user();
    $task = $update->task;
    $isCustomer = $reader->isCustomer();
    $replyErrors = $errors->getBag('reply' . $update->id);
    $answerErrors = $errors->getBag('answer' . $update->id);
    $pictures = $update->files->filter(fn ($f) => $f->isImage());
    $otherFiles = $update->files->reject(fn ($f) => $f->isImage());
@endphp

<article class="card overflow-hidden">
    {{-- Header: what this is and the customer's answer --}}
    <div class="flex flex-wrap items-start justify-between gap-3 border-b border-line bg-soft/60 px-5 py-4">
        <div class="min-w-0">
            <p class="text-xs font-semibold uppercase tracking-wide text-brand-600">{{ $isCustomer ? 'Ready for you to check' : 'Shown to the customer' }}</p>
            <h3 class="mt-0.5 font-semibold text-gray-900">{{ $task->title }}</h3>
            <p class="text-xs text-gray-500">Shown {{ $update->created_at->format('d M Y, H:i') }}</p>
        </div>
        <span class="shrink-0 rounded-full px-2.5 py-1 text-xs font-semibold {{ $update->statusColor() }}">
            {{ $update->status == 'Waiting' ? ($isCustomer ? 'Waiting for your answer' : 'Waiting for the customer') : $update->status }}
        </span>
    </div>

    <div class="space-y-4 p-5">
        <p class="whitespace-pre-line text-sm leading-relaxed text-gray-700">{{ $update->message }}</p>

        @if ($update->link)
            <a href="{{ $update->link }}" target="_blank" rel="noopener noreferrer" class="btn btn-outline px-3 py-1.5 text-sm">
                <x-icon name="external" class="h-4 w-4" /> Open the work
            </a>
        @endif

        {{-- Pictures large enough to look at; other files as cards --}}
        @if ($pictures->isNotEmpty())
            <div class="grid gap-3 sm:grid-cols-2">
                @foreach ($pictures as $file)
                    <a href="{{ route('attachments.show', $file) }}" target="_blank" rel="noopener" title="{{ $file->original_name }}"
                       class="block overflow-hidden rounded-xl border border-line bg-white transition hover:border-brand-300 hover:shadow">
                        <img src="{{ route('attachments.show', $file) }}" alt="{{ $file->original_name }}" loading="lazy" class="h-48 w-full object-cover object-top">
                    </a>
                @endforeach
            </div>
        @endif
        @if ($otherFiles->isNotEmpty())
            <x-attachment-list :attachments="$otherFiles" />
        @endif

        {{-- The customer's answer --}}
        @if ($update->status != 'Waiting')
            <div class="rounded-xl border p-4 text-sm {{ $update->status == 'Looks good' ? 'border-green-200 bg-green-50 text-green-900' : 'border-red-200 bg-red-50 text-red-900' }}">
                <p class="font-semibold">
                    {{ $isCustomer ? 'You answered' : $update->order()->customer->name . ' answered' }}: {{ $update->status }}
                    <span class="font-normal opacity-70">· {{ $update->answered_at->format('d M Y, H:i') }}</span>
                </p>
                @if ($update->answer)
                    <p class="mt-1 whitespace-pre-line">{{ $update->answer }}</p>
                @endif
                @if ($update->forwarded_at && ! $isCustomer)
                    <p class="mt-2 text-xs opacity-80">Sent to {{ $task->assignee->name }} on {{ $update->forwarded_at->format('d M Y') }}.</p>
                @elseif ($update->forwarded_at)
                    <p class="mt-2 text-xs opacity-80">Our team is working on your changes.</p>
                @endif
            </div>
        @endif

        {{-- Customer: answer while waiting --}}
        @if ($isCustomer && $update->status == 'Waiting')
            <div class="rounded-xl border border-brand-200 bg-brand-50/60 p-4">
                <p class="text-sm font-semibold text-gray-900">What do you think?</p>
                <div class="mt-3 flex flex-wrap gap-3">
                    <form method="POST" action="{{ route('customer.work-updates.answer', $update) }}">
                        @csrf
                        <input type="hidden" name="answer" value="good">
                        <button type="submit" class="btn btn-primary"><x-icon name="check" class="h-4 w-4" /> Looks good</button>
                    </form>
                    {{-- open:w-full: when opened, the box takes the whole row, so the text area has room --}}
                    <details class="open:w-full" @if ($answerErrors->any()) open @endif>
                        <summary class="btn btn-outline cursor-pointer">Changes needed</summary>
                        <form method="POST" action="{{ route('customer.work-updates.answer', $update) }}" class="mt-3" novalidate>
                            @csrf
                            <input type="hidden" name="answer" value="changes">
                            <label for="change_note_{{ $update->id }}" class="form-label">What should we change? Where?</label>
                            <textarea id="change_note_{{ $update->id }}" name="note" rows="3" placeholder="e.g. Make the menu bigger and use our green colour on the buttons."
                                      class="form-field {{ $answerErrors->any() ? 'border-red-400' : 'border-gray-300' }}">{{ $answerErrors->any() ? old('note') : '' }}</textarea>
                            @if ($answerErrors->any())
                                <p class="form-error">{{ $answerErrors->first() }}</p>
                            @endif
                            <button type="submit" class="btn btn-danger mt-3">Send my changes</button>
                        </form>
                    </details>
                </div>
            </div>
        @endif

        {{-- Admin: send the customer's changes to the team member --}}
        @if ($reader->isAdmin() && $update->needsForwarding())
            <form method="POST" action="{{ route('admin.work-updates.forward', $update) }}"
                  class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-amber-200 bg-amber-50 p-4">
                @csrf
                <p class="text-sm text-amber-900">The task opens again for {{ $task->assignee->name }} with the customer's words.</p>
                <button type="submit" class="btn btn-primary px-4 py-2 text-sm">Send the changes to {{ $task->assignee->name }}</button>
            </form>
        @endif

        {{-- Replies --}}
        <div class="border-t border-line pt-4">
            <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Conversation ({{ $update->comments->count() }})</p>
            @if ($update->comments->isNotEmpty())
                <ul class="mt-3 space-y-3">
                    @foreach ($update->comments as $comment)
                        @php $mine = $comment->user_id == $reader->id; @endphp
                        <li class="flex {{ $mine ? 'justify-end' : 'justify-start' }}">
                            <div class="max-w-[85%] rounded-2xl px-4 py-2.5 text-sm {{ $mine ? 'bg-brand-600 text-white' : 'bg-soft text-gray-800' }}">
                                <p class="text-xs font-semibold {{ $mine ? 'text-brand-100' : 'text-gray-500' }}">
                                    {{ $mine ? 'You' : $comment->authorNameFor($reader) }} · {{ $comment->created_at->format('d M, H:i') }}
                                </p>
                                <p class="mt-0.5 whitespace-pre-line">{{ $comment->body }}</p>
                                <x-screenshots :attachments="$comment->files" />
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif

            <form method="POST" action="{{ route('work-updates.comments.store', $update) }}" enctype="multipart/form-data" class="mt-3" novalidate>
                @csrf
                <label for="reply_{{ $update->id }}" class="sr-only">Your reply</label>
                <textarea id="reply_{{ $update->id }}" name="body" rows="2" placeholder="Write a reply..."
                          class="form-field {{ $replyErrors->any() ? 'border-red-400' : 'border-gray-300' }}">{{ $replyErrors->any() ? old('body') : '' }}</textarea>
                @if ($replyErrors->any())
                    <p class="form-error">{{ $replyErrors->first() }}</p>
                @endif
                <div class="mt-2 flex flex-wrap items-center justify-between gap-3">
                    <label class="text-xs text-gray-500">
                        Pictures (optional, up to 3):
                        <input type="file" name="pictures[]" multiple accept=".jpg,.jpeg,.png,.webp" class="mt-1 block text-xs">
                    </label>
                    <button type="submit" class="btn btn-primary px-4 py-2 text-sm">Send reply</button>
                </div>
            </form>
        </div>
    </div>
</article>
