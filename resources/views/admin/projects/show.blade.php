{{--
    One project for the admin: GET /admin/projects/{id}  (plan Day 28-29)
    ProjectController@show gives $project, $order, $tasks (with assignee) and $members (active team members).
    Left: the status of every task. Right: "Add task" with the "Assign to" list.
--}}
@extends('layouts.dashboard')

@section('title', $project->title)

@section('content')
    <a href="{{ route('admin.projects.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-gray-500 hover:text-gray-900">
        <x-icon name="arrow-left" class="h-4 w-4" /> All projects
    </a>

    {{-- 1. Title, order and overall progress --}}
    <div class="mb-6 mt-3 flex flex-wrap items-start justify-between gap-3">
        <div class="min-w-0">
            <h1 class="page-title flex items-center gap-3"><x-page-icon name="briefcase" color="sky" /> <span class="min-w-0">{{ $project->title }}</span></h1>
            <p class="page-subtitle">
                <a href="{{ route('admin.orders.show', $order) }}" class="font-medium text-brand-600 hover:text-brand-700">Order #{{ $order->id }}</a>
                · {{ $order->customer->name }} · started {{ $project->start_date->format('d M Y') }}
                @if ($order->deadline)
                    · deadline {{ $order->deadline->format('d M Y') }}
                @endif
            </p>
        </div>
        <x-status-badge :order="$order" />
    </div>

    @php
        // How many tasks are in each status, e.g. ['To Do' => 2, 'In Progress' => 1, ...]
        $counts = [];
        foreach (\App\Models\Task::STATUSES as $status) {
            $counts[$status] = $tasks->where('status', $status)->count();
        }
    @endphp

    <div class="card mb-6 p-5 sm:p-6">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="font-semibold text-gray-900">Overall progress</h2>
            <p class="text-sm text-gray-500">{{ $tasks->count() }} {{ $tasks->count() == 1 ? 'task' : 'tasks' }}</p>
        </div>
        <x-progress-bar :value="$project->progress()" class="mt-3" />
        <div class="mt-4 flex flex-wrap gap-2">
            @foreach ($counts as $status => $count)
                <span class="rounded-full border border-line px-2.5 py-1 text-xs text-gray-600">{{ $status }}: <strong class="text-gray-900">{{ $count }}</strong></span>
            @endforeach
        </div>
    </div>

    {{-- Send the preview to the customer (plan Day 33): only when every task is approved --}}
    @if ($order->status == 'Advance Paid')
        <div class="card mb-6 border-t-4 border-t-cyan-500 p-5 sm:p-6">
            <h2 class="font-semibold text-gray-900">Send the preview to the customer</h2>
            @if ($project->canSendPreview())
                <p class="mb-4 mt-1 text-sm text-gray-500">Every task is approved. Add the link where {{ $order->customer->name }} can see the website.</p>
                <form method="POST" action="{{ route('admin.projects.send-preview', $project) }}" novalidate class="grid items-start gap-x-4 sm:grid-cols-[1fr_auto]">
                    @csrf
                    <x-form-input label="Preview link" name="preview_link" type="url" placeholder="https://preview.example.com" />
                    <button type="submit" class="btn btn-primary w-full sm:mt-7 sm:w-auto">Send preview</button>
                </form>
            @else
                <p class="mt-1 text-sm text-gray-500">The preview can be sent when every task is approved. Add tasks and review the submitted work first.</p>
            @endif
        </div>
    @elseif ($order->status == 'Preview Sent')
        <div class="mb-6 rounded-xl border border-cyan-200 bg-cyan-50 p-4 text-sm text-cyan-900">
            The preview was sent: <a href="{{ $order->preview_link }}" target="_blank" rel="noopener noreferrer" class="break-all font-semibold underline">{{ $order->preview_link }}</a>.
            Waiting for {{ $order->customer->name }} to approve it or ask for revisions.
        </div>
    @endif

    {{-- Open revision comments from the customer (plan Day 34) --}}
    @php
        $openRevisions = $order->revisionRequests()->where('status', 'Open')->count();
    @endphp
    @if ($openRevisions > 0)
        <div class="mb-6 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
            <span>The customer asked for {{ $openRevisions }} {{ $openRevisions == 1 ? 'revision' : 'revisions' }} after the preview.</span>
            <a href="{{ route('admin.revisions.index') }}" class="btn btn-outline px-3 py-1.5 text-xs">See the comments and add correction tasks</a>
        </div>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">

        {{-- 2. Tasks --}}
        <div class="min-w-0 space-y-3 lg:col-span-2">
            @forelse ($tasks as $task)
                <div class="card p-4 sm:p-5 {{ $task->statusAccent() }}">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0">
                            <h3 class="font-semibold text-gray-900">{{ $task->title }}</h3>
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
                            <a href="{{ $latest->work_link }}" target="_blank" rel="noopener noreferrer"
                               class="mt-2 inline-flex items-center gap-1 break-all text-sm font-semibold text-brand-600 hover:text-brand-700">
                                {{ $latest->work_link }} <x-icon name="external" class="h-4 w-4" />
                            </a>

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
            @empty
                <div class="card px-6 py-14 text-center">
                    <x-icon name="tasks" class="mx-auto h-10 w-10 text-gray-300" />
                    <p class="mt-3 text-gray-500">No tasks yet. Add the first task with the form.</p>
                </div>
            @endforelse

            {{-- Short history of the order and project (plan Day 37) --}}
            <x-activity-history :order="$order" />

            {{-- The customer's requirements and files, to plan the tasks --}}
            <details class="card p-5 sm:p-6">
                <summary class="cursor-pointer font-semibold text-gray-900">Customer's requirements and files</summary>
                <p class="mt-3 whitespace-pre-line text-sm leading-relaxed text-gray-600">{{ $order->requirementsText() }}</p>
                <div class="mt-4">
                    <x-attachment-list :attachments="$order->attachments" />
                </div>
            </details>
        </div>

        {{-- 3. Add task --}}
        <div class="card h-fit border-t-4 border-t-orange-400 p-6">
            <h2 class="font-semibold text-gray-900">Add task</h2>
            <p class="mb-5 mt-1 text-sm text-gray-500">Each task goes to one team member.</p>
            <a href="{{ route('admin.tasks.suggest', $project) }}" class="btn btn-outline mb-5 w-full"><x-icon name="sparkles" class="h-4 w-4" /> {{ $project->task_draft ? 'Open draft list' : 'Suggest tasks' }}</a>

            @if ($members->isEmpty())
                <p class="rounded-lg bg-amber-50 p-3 text-sm text-amber-800">
                    There is no active team member. <a href="{{ route('admin.team.index') }}" class="font-semibold underline">Add one on the Team page</a> first.
                </p>
            @else
                {{-- enctype="multipart/form-data": needed to send files --}}
                <form method="POST" action="{{ route('admin.tasks.store', $project) }}" enctype="multipart/form-data" novalidate>
                    @csrf
                    <x-form-input label="Title" name="title" placeholder="e.g. Design the home page" />
                    <x-form-textarea label="Description" name="description" rows="4" hint="What exactly should be done? Write it here, or attach a file below." />
                    <x-file-drop label="Files (optional)" hint="A PDF brief, a Word file, a design or pictures for the team member. Up to 5 files, 10 MB each." />
                    <x-form-input label="Due date" name="due_date" type="date" :min="now()->format('Y-m-d')" />

                    <div class="mb-5">
                        <label for="assigned_to" class="form-label">Assign to</label>
                        <select id="assigned_to" name="assigned_to"
                                class="form-field {{ $errors->has('assigned_to') ? 'border-red-400 bg-red-50/40' : 'border-gray-300' }}">
                            <option value="">-- Choose a team member --</option>
                            @foreach ($members as $member)
                                <option value="{{ $member->id }}" @selected(old('assigned_to') == $member->id)>
                                    {{ $member->name }}{{ $member->skill ? ' · ' . $member->skill : '' }}
                                </option>
                            @endforeach
                        </select>
                        @error('assigned_to')
                            <p class="form-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <button type="submit" class="btn btn-primary w-full"><x-icon name="plus" class="h-4 w-4" /> Add task</button>
                </form>
            @endif
        </div>
    </div>
@endsection
