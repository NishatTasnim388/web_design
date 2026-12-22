{{--
    One task for the admin, with everything that can be done to it:
    review the handed-in work (Approve / Request corrections), show it to the customer,
    see the customer's answer and replies, edit / re-assign, delete, add more work.
    Use:  <x-admin-task-card :task="$task" :order="$order" />            (project page)
          <x-admin-task-card :task="$task" :order="$order" show-project /> (Tasks page: also says which project)
    The task needs: assignee, submissions (submitter, reviewer, files), workUpdates (files, comments.author, comments.files).
--}}
@props(['task', 'order', 'showProject' => false])

<div id="task-{{ $task->id }}" class="card scroll-mt-24 p-4 sm:p-5 {{ $task->statusAccent() }}">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div class="min-w-0">
            <h3 class="font-semibold text-gray-900">{{ $task->title }}</h3>
            @if ($showProject)
                <a href="{{ route('admin.projects.show', $task->project_id) }}" class="mt-0.5 block text-xs font-medium text-brand-600 hover:text-brand-700">{{ $task->project->title }} · Order #{{ $order->id }}</a>
            @endif
            <p class="mt-0.5 text-sm text-gray-500">
                {{ $task->assignee->name }}
                @if (! $task->assignee->isActive())
                    <span class="text-amber-600">(deactivated)</span>
                @endif
                ·
                <span class="{{ $task->isOverdue() ? 'font-semibold text-red-600' : '' }}">
                    due {{ $task->due_date->format('d M Y') }}{{ $task->isOverdue() ? ' (late)' : '' }}
                </span>
            </p>
        </div>
        <x-task-status :task="$task" />
    </div>

    @if (trim($task->description) != '')
        <p class="mt-3 line-clamp-2 whitespace-pre-line text-sm text-gray-600">{{ $task->description }}</p>
    @endif
    @if ($task->attachments->isNotEmpty())
        <p class="mt-2 text-xs font-medium text-gray-500">{{ $task->attachments->count() }} file(s) attached</p>
    @endif
    <x-progress-bar :value="$task->progress" class="mt-4" />

    @if ($task->status == 'Correction Needed' && $task->correction_note)
        <p class="mt-3 rounded-lg bg-amber-50 p-3 text-sm text-amber-900"><strong>Sent back:</strong> {{ $task->correction_note }}</p>
    @endif

    {{-- Internal review (plan Day 32): the newest submission of a Submitted task, with Approve / Request corrections --}}
    @php
        $latest = $task->submissions->sortByDesc('id')->first();
    @endphp
    @if ($task->status == 'Submitted' && $latest)
        <div class="mt-4 rounded-xl border border-purple-200 bg-purple-50/60 p-4">
            <p class="text-xs font-semibold uppercase tracking-wide text-purple-700">Submitted by {{ $latest->submitter->name }} · {{ $latest->submitted_at->format('d M Y, H:i') }}</p>
            <p class="mt-2 whitespace-pre-line text-sm text-gray-700">{{ $latest->note }}</p>
            @if ($latest->private_note)
                <p class="mt-2 rounded-lg bg-white p-2.5 text-xs text-gray-700"><x-icon name="lock" class="inline h-3.5 w-3.5" /> <strong>Only for you:</strong> {{ $latest->private_note }}</p>
            @endif
            @if ($latest->work_link)
                <a href="{{ $latest->work_link }}" target="_blank" rel="noopener noreferrer"
                   class="mt-2 inline-flex items-center gap-1 break-all text-sm font-semibold text-brand-600 hover:text-brand-700">
                    {{ $latest->work_link }} <x-icon name="external" class="h-4 w-4" />
                </a>
            @endif
            <x-work-files :files="$latest->files" />

            <div class="mt-4 grid gap-3 sm:grid-cols-2">
                <form method="POST" action="{{ route('admin.tasks.approve', $task) }}">
                    @csrf
                    <button type="submit" class="btn btn-primary w-full"><x-icon name="check" class="h-4 w-4" /> Approve</button>
                </form>
                {{-- The error belongs to the task whose form was sent (task_id comes back with old()) --}}
                @php $wrongNote = $errors->has('correction_note') && old('task_id') == $task->id; @endphp
                <details class="sm:col-span-2" @if ($wrongNote) open @endif>
                    <summary class="btn btn-outline w-full cursor-pointer">Request corrections</summary>
                    <form method="POST" action="{{ route('admin.tasks.corrections', $task) }}" class="mt-3" novalidate>
                        @csrf
                        <input type="hidden" name="task_id" value="{{ $task->id }}">
                        <label for="correction_note_{{ $task->id }}" class="form-label">What must be corrected?</label>
                        <textarea id="correction_note_{{ $task->id }}" name="correction_note" rows="3"
                                  class="form-field {{ $wrongNote ? 'border-red-400' : 'border-gray-300' }}">{{ $wrongNote ? old('correction_note') : '' }}</textarea>
                        @if ($wrongNote)
                            @error('correction_note')
                                <p class="form-error">{{ $message }}</p>
                            @enderror
                        @endif
                        <button type="submit" class="btn btn-danger mt-3 w-full">Send back to {{ $task->assignee->name }}</button>
                    </form>
                </details>
            </div>
        </div>
    @endif

    {{-- Show the handed-in work to the customer (e.g. the finished design) and get the customer's opinion --}}
    @php
        $shareable = $task->submissions->flatMap->files->where('admin_only', false);
        $newestFiles = $latest ? $latest->files->where('admin_only', false)->pluck('id')->all() : [];
        $shareErrors = $errors->getBag('share' . $task->id);
        $orderOpen = ! in_array($order->status, ['Completed', 'Cancelled', 'Rejected']);
    @endphp
    @if ($latest && $orderOpen)
        <details class="mt-4 rounded-xl border border-brand-200 bg-brand-50/40 p-4" @if ($shareErrors->any()) open @endif>
            <summary class="cursor-pointer text-sm font-semibold text-brand-700"><x-icon name="globe" class="inline h-4 w-4" /> Show this work to {{ $order->customer->name }}</summary>
            <form method="POST" action="{{ route('admin.tasks.share', $task) }}" class="mt-3" novalidate>
                @csrf
                <label for="share_message_{{ $task->id }}" class="form-label">Message for the customer</label>
                <textarea id="share_message_{{ $task->id }}" name="message" rows="3"
                          class="form-field {{ $shareErrors->has('message') ? 'border-red-400' : 'border-gray-300' }}">{{ $shareErrors->any() ? old('message') : 'The ' . strtolower($task->title) . ' is ready. Please have a look and tell us if anything should be changed.' }}</textarea>
                @if ($shareErrors->has('message'))
                    <p class="form-error">{{ $shareErrors->first('message') }}</p>
                @endif
                <label for="share_link_{{ $task->id }}" class="form-label mt-3">Link (optional)</label>
                <input id="share_link_{{ $task->id }}" type="url" name="link" value="{{ $shareErrors->any() ? old('link') : $latest->work_link }}"
                       class="form-field {{ $shareErrors->has('link') ? 'border-red-400' : 'border-gray-300' }}">
                @if ($shareErrors->has('link'))
                    <p class="form-error">{{ $shareErrors->first('link') }}</p>
                @endif
                @if ($shareable->isNotEmpty())
                    <p class="form-label mt-3">Files to show</p>
                    <ul class="space-y-1.5">
                        @foreach ($shareable as $file)
                            <li>
                                <label class="flex items-center gap-2 text-sm text-gray-700">
                                    <input type="checkbox" name="files[]" value="{{ $file->id }}" @checked(in_array($file->id, $newestFiles)) class="h-4 w-4 rounded border-gray-300">
                                    <span class="truncate">{{ $file->original_name }}</span>
                                </label>
                            </li>
                        @endforeach
                    </ul>
                @endif
                @if ($task->submissions->flatMap->files->where('admin_only', true)->isNotEmpty() || $task->submissions->whereNotNull('private_note')->isNotEmpty())
                    <p class="mt-3 text-xs text-gray-500"><x-icon name="lock" class="inline h-3.5 w-3.5" /> Admin-only files and notes are never shown.</p>
                @endif
                <button type="submit" class="btn btn-primary mt-4 px-4 py-2 text-sm">Show to the customer</button>
            </form>
        </details>
    @endif

    @foreach ($task->workUpdates as $update)
        <div class="mt-4">
            <x-work-update :update="$update" />
        </div>
    @endforeach

    {{-- Who submitted and who reviewed, for every earlier submission --}}
    @if ($task->submissions->isNotEmpty())
        <details class="mt-3">
            <summary class="cursor-pointer text-xs font-semibold text-gray-500">History ({{ $task->submissions->count() }})</summary>
            <ul class="mt-2 space-y-2 text-xs text-gray-600">
                @foreach ($task->submissions->sortByDesc('id') as $s)
                    <li class="rounded-lg bg-soft p-2.5">
                        {{ $s->submitted_at->format('d M, H:i') }}: submitted by <strong>{{ $s->submitter->name }}</strong>
                        ·
                        @if ($s->review_result)
                            {{ $s->review_result }} by <strong>{{ $s->reviewer->name }}</strong> ({{ $s->reviewed_at->format('d M, H:i') }})
                        @else
                            waiting for review
                        @endif
                        @if ($s->private_note)
                            <span class="mt-1 block"><x-icon name="lock" class="inline h-3 w-3" /> {{ $s->private_note }}</span>
                        @endif
                        <x-work-files :files="$s->files" />
                    </li>
                @endforeach
            </ul>
        </details>
    @endif

    <div class="mt-4 flex flex-wrap justify-end gap-2 border-t border-line pt-3">
        @if ($task->status != 'Approved')
            <a href="{{ route('admin.tasks.edit', $task) }}" class="btn btn-outline px-3 py-1.5 text-xs">Edit / re-assign</a>
            {{-- DELETE: an HTML form can only send POST, so @method('DELETE') adds a hidden field --}}
            <form method="POST" action="{{ route('admin.tasks.destroy', $task) }}"
                  onsubmit="return confirm(@js('Delete the task "' . $task->title . '"?'))">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn px-3 py-1.5 text-xs text-red-600 hover:bg-red-50">Delete</button>
            </form>
        @else
            <span class="text-xs text-gray-400">Approved: use "Add more work" to open it again.</span>
        @endif
    </div>

    {{-- More work for this task, also when it is finished. The member gets a notification. --}}
    @php $workErrors = $errors->getBag('work'.$task->id); @endphp
    <details class="mt-4 border-t border-line pt-3" @if ($workErrors->any()) open @endif>
        <summary class="btn btn-outline inline-flex cursor-pointer px-3 py-1.5 text-xs">+ Add more work</summary>
        <form method="POST" action="{{ route('admin.tasks.add-work', $task) }}" enctype="multipart/form-data" class="mt-3" novalidate>
            @csrf
            <label for="work_note_{{ $task->id }}" class="form-label">What should {{ $task->assignee->name }} add or change?</label>
            <textarea id="work_note_{{ $task->id }}" name="note" rows="3" class="form-field {{ $workErrors->any() ? 'border-red-400' : 'border-gray-300' }}"></textarea>
            <label for="work_files_{{ $task->id }}" class="form-label mt-3">Files (optional)</label>
            <input id="work_files_{{ $task->id }}" type="file" name="attachments[]" multiple accept=".pdf,.doc,.docx,.txt,.jpg,.jpeg,.png,.webp" class="block w-full text-sm text-gray-600">
            @if ($workErrors->any())
                <p class="form-error">{{ $workErrors->first() }}</p>
            @endif
            @if (in_array($task->status, ['Submitted', 'Approved']))
                <p class="mt-2 text-xs text-amber-700">This task is {{ strtolower($task->status) }}. It opens again as In Progress.</p>
            @endif
            <button type="submit" class="btn btn-primary mt-3 px-4 py-2 text-sm">Send to {{ $task->assignee->name }}</button>
        </form>
    </details>
</div>
