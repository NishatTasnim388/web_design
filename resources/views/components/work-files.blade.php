{{--
    The files a team member handed in with a submission, for the admin and the team member.
    Admin-only files get a lock label: they are never shown to the customer.
    Use:  <x-work-files :files="$submission->files" />
--}}
@props(['files'])

@if ($files->isNotEmpty())
    <ul class="mt-3 flex flex-wrap gap-2">
        @foreach ($files as $file)
            <li>
                <a href="{{ route('attachments.show', $file) }}" target="_blank" rel="noopener"
                   class="inline-flex max-w-[16rem] items-center gap-1.5 rounded-lg border px-2.5 py-1.5 text-xs font-medium transition hover:border-brand-300 {{ $file->admin_only ? 'border-gray-300 bg-gray-100 text-gray-700' : 'border-line bg-white text-gray-800' }}">
                    @if ($file->admin_only)
                        <x-icon name="lock" class="h-3.5 w-3.5 shrink-0" />
                    @else
                        <x-icon name="external" class="h-3.5 w-3.5 shrink-0 text-gray-400" />
                    @endif
                    <span class="truncate">{{ $file->original_name }}</span>
                    @if ($file->admin_only)
                        <span class="shrink-0 text-[10px] uppercase text-gray-500">admin only</span>
                    @endif
                </a>
            </li>
        @endforeach
    </ul>
@endif
