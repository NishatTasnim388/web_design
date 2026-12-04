{{--
    The files a customer attached to an order, as small clickable cards.
    Use:  <x-attachment-list :attachments="$order->attachments" />
    Each link goes through AttachmentController, which checks who may open the file.
--}}
@props(['attachments'])

@if ($attachments->isNotEmpty())
    <ul class="grid gap-3 sm:grid-cols-2">
        @foreach ($attachments as $file)
            @php
                // Small coloured label for the file type
                $label = 'DOC';
                $color = 'bg-sky-50 text-sky-700';
                if ($file->isPdf()) {
                    $label = 'PDF';
                    $color = 'bg-red-50 text-red-700';
                }
                if ($file->isImage()) {
                    $label = 'IMG';
                    $color = 'bg-emerald-50 text-emerald-700';
                }
            @endphp
            <li>
                <a href="{{ route('attachments.show', $file) }}" target="_blank" rel="noopener"
                   class="flex items-center gap-3 rounded-xl border border-line p-3 transition hover:border-brand-300 hover:bg-brand-50/40">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg text-[11px] font-bold {{ $color }}">{{ $label }}</span>
                    <span class="min-w-0 flex-1">
                        <span class="block truncate text-sm font-medium text-gray-900">{{ $file->original_name }}</span>
                        <span class="block text-xs text-gray-400">{{ $file->sizeLabel() }} · {{ $file->opensInBrowser() ? 'Open' : 'Download' }}</span>
                    </span>
                    <x-icon :name="$file->opensInBrowser() ? 'external' : 'arrow-right'" class="h-4 w-4 text-gray-400" />
                </a>
            </li>
        @endforeach
    </ul>
@else
    <p class="text-sm text-gray-400">No files attached.</p>
@endif
