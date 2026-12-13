{{--
    The screenshots of a change request: small pictures that open full size in a new tab.
    Use:  <x-screenshots :attachments="$revision->attachments" />
    The picture address goes through AttachmentController, which checks who may open the file.
--}}
@props(['attachments'])

@if ($attachments->isNotEmpty())
    <ul class="mt-3 flex flex-wrap gap-3">
        @foreach ($attachments as $file)
            <li>
                <a href="{{ route('attachments.show', $file) }}" target="_blank" rel="noopener" title="{{ $file->original_name }}"
                   class="block overflow-hidden rounded-lg border border-line bg-white transition hover:border-brand-300 hover:shadow">
                    @if ($file->isImage())
                        <img src="{{ route('attachments.show', $file) }}" alt="{{ $file->original_name }}" loading="lazy" class="h-24 w-32 object-cover object-top">
                    @else
                        <span class="flex h-24 w-32 items-center justify-center px-2 text-center text-xs text-gray-500">{{ $file->original_name }}</span>
                    @endif
                </a>
            </li>
        @endforeach
    </ul>
@endif
