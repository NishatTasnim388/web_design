{{--
    One task for the team member: GET /team/tasks/{id}  (plan Day 30)
    Team\TaskController@show gives $task, $project and $order.
    Left: the task, the customer's requirements and files. Right: update the status and progress.
--}}
@extends('layouts.dashboard')

@section('title', $task->title)

@section('content')
    <a href="{{ route('team.dashboard') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-gray-500 hover:text-gray-900">
        <x-icon name="arrow-left" class="h-4 w-4" /> My tasks
    </a>

    <div class="mb-6 mt-3 flex flex-wrap items-start justify-between gap-3">
        <div class="min-w-0">
            <h1 class="page-title flex items-center gap-3"><x-page-icon name="tasks" color="emerald" /> <span class="min-w-0">{{ $task->title }}</span></h1>
            <p class="page-subtitle">{{ $project->title }} · Order #{{ $order->id }}</p>
        </div>
        <x-task-status :task="$task" />
    </div>

    {{-- What the admin added or changed. Coloured strongly the first time the member sees it. --}}
    @if ($task->news_text)
        <div class="mb-6 rounded-2xl border p-4 text-sm {{ $isNew ? 'border-amber-400 bg-amber-100 text-amber-900 ring-4 ring-amber-200' : 'border-amber-200 bg-amber-50 text-amber-900' }}">
            <p class="flex items-center gap-2 font-semibold">
                <x-icon name="info" class="h-5 w-5" /> Update from the admin
                @if ($isNew)
                    <span class="rounded-full bg-red-600 px-2 py-0.5 text-[11px] font-bold text-white">NEW</span>
                @endif
            </p>
            <p class="mt-2 whitespace-pre-line">{{ $task->news_text }}</p>
        </div>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="min-w-0 space-y-6 lg:col-span-2">

            {{-- 1. The task --}}
            <div class="card p-5 sm:p-6">
                <dl class="grid grid-cols-2 gap-4">
                    <x-info-item label="Due date" :value="$task->due_date->format('d M Y') . ($task->isOverdue() ? ' (late)' : '')" />
                    <x-info-item label="Project deadline" :value="$order->deadline ? $order->deadline->format('d M Y') : '-'" />
                </dl>
                <h2 class="mt-6 font-semibold text-gray-900">What to do</h2>
                @if (trim($task->description) != '')
                    <p class="mt-2 whitespace-pre-line leading-relaxed text-gray-600">{{ $task->description }}</p>
                @elseif ($task->attachments->isNotEmpty())
                    <p class="mt-2 text-sm text-gray-500">No written text. Please open the attached file(s).</p>
                @endif

                {{-- Files the admin attached to this task (a PDF brief, a design, pictures) --}}
                @if ($task->attachments->isNotEmpty())
                    <div class="mt-4">
                        <h3 class="mb-2 text-sm font-semibold text-gray-900">Files from the admin</h3>
                        <x-attachment-list :attachments="$task->attachments" />
                    </div>
                @endif

                {{-- The customer's own words and screenshots (only for tasks made from a change request) --}}
                @if ($change)
                    <div class="mt-5 rounded-xl border border-line bg-soft p-4">
                        <h3 class="text-sm font-semibold text-gray-900">Customer's {{ strtolower($change->type) }} report</h3>
                        <p class="mt-2 whitespace-pre-line text-sm text-gray-700">{{ $change->comments }}</p>
                        @if ($change->page_url)
                            <p class="mt-2 break-all text-xs text-gray-500">Page: {{ $change->page_url }}</p>
                        @endif
                        <x-screenshots :attachments="$change->attachments" />
                    </div>
                @endif

                @if ($task->correction_note)
                    <div class="mt-5 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                        <strong>Corrections from the admin:</strong> {{ $task->correction_note }}
                    </div>
                @endif
            </div>

            {{-- Earlier submissions of this task, newest first, with the admin's decision --}}
            @if ($submissions->isNotEmpty())
                <div class="card p-5 sm:p-6">
                    <h2 class="font-semibold text-gray-900">My submissions</h2>
                    <ul class="mt-3 space-y-3">
                        @foreach ($submissions as $submission)
                            <li class="rounded-xl border border-line p-4 text-sm">
                                <p class="text-xs text-gray-400">{{ $submission->submitted_at->format('d M Y, H:i') }}</p>
                                <p class="mt-1 whitespace-pre-line text-gray-700">{{ $submission->note }}</p>
                                @if ($submission->private_note)
                                    <p class="mt-2 rounded-lg bg-gray-100 p-2.5 text-xs text-gray-700"><x-icon name="lock" class="inline h-3.5 w-3.5" /> <strong>Only for the admin:</strong> {{ $submission->private_note }}</p>
                                @endif
                                @if ($submission->work_link)
                                    <a href="{{ $submission->work_link }}" target="_blank" rel="noopener noreferrer"
                                       class="mt-2 inline-flex items-center gap-1 break-all font-semibold text-brand-600 hover:text-brand-700">
                                        {{ $submission->work_link }} <x-icon name="external" class="h-4 w-4" />
                                    </a>
                                @endif
                                <x-work-files :files="$submission->files" />
                                <p class="mt-2 text-xs font-semibold {{ $submission->review_result == 'Approved' ? 'text-green-600' : ($submission->review_result ? 'text-amber-600' : 'text-purple-600') }}">
                                    @if ($submission->review_result)
                                        {{ $submission->review_result }} by {{ $submission->reviewer->name }}, {{ $submission->reviewed_at->format('d M Y') }}
                                    @else
                                        Waiting for the admin's review
                                    @endif
                                </p>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- The work of this task the admin showed to the customer: the customer's answer and the replies --}}
            @if ($workUpdates->isNotEmpty())
                <div id="work-updates" class="space-y-4">
                    <h2 class="font-semibold text-gray-900">Shown to the customer</h2>
                    @foreach ($workUpdates as $update)
                        <x-work-update :update="$update" />
                    @endforeach
                </div>
            @endif

            {{-- 2. What the customer wants, with the files they attached --}}
            <div class="card p-5 sm:p-6">
                <h2 class="font-semibold text-gray-900">Customer's requirements</h2>
                <p class="mt-1 text-sm text-gray-500">{{ $order->service->name }}</p>
                <p class="mt-3 whitespace-pre-line leading-relaxed text-gray-600">{{ $order->requirementsText() }}</p>
                @if ($order->reference_links)
                    <h3 class="mt-5 text-sm font-semibold text-gray-900">Reference links</h3>
                    <p class="mt-1 whitespace-pre-line break-words text-sm text-gray-600">{{ $order->reference_links }}</p>
                @endif
                <h3 class="mb-3 mt-5 text-sm font-semibold text-gray-900">Attachments</h3>
                <x-attachment-list :attachments="$order->attachments" />
            </div>

            {{-- Messages about this order --}}
            <x-order-messages :order="$order" />
        </div>

        {{-- Right column: progress and submit stay together, so there is no gap between them.
             On a phone it comes first (order-first): it is what the member does here. --}}
        <div class="order-first min-w-0 space-y-6 lg:order-none">

        {{-- 3. Update progress --}}
        <div class="card border-t-4 border-t-emerald-500 p-6">
            <h2 class="font-semibold text-gray-900">My progress</h2>
            <x-progress-bar :value="$task->progress" class="mt-3" />

            {{-- Not started yet: one click to start (In Progress, 5%) instead of the form below --}}
            @if ($task->status == \App\Models\Task::TO_DO)
                <form method="POST" action="{{ route('team.tasks.progress', $task) }}" class="mt-5">
                    @csrf
                    <input type="hidden" name="status" value="{{ \App\Models\Task::IN_PROGRESS }}">
                    <input type="hidden" name="progress" value="5">
                    <button type="submit" class="btn btn-primary w-full"><x-icon name="clock" class="h-4 w-4" /> Start working</button>
                </form>
                <p class="mt-2 text-center text-xs text-gray-400">or set the status yourself:</p>
            @endif

            @if ($task->memberCanUpdate())
                <form method="POST" action="{{ route('team.tasks.progress', $task) }}" class="{{ $task->status == \App\Models\Task::TO_DO ? 'mt-3' : 'mt-6' }}" novalidate>
                    @csrf

                    <div class="mb-5">
                        <label for="status" class="form-label">Status</label>
                        <select id="status" name="status" class="form-field border-gray-300">
                            @foreach (\App\Models\Task::MEMBER_STATUSES as $status)
                                <option value="{{ $status }}" @selected(old('status', $task->status) == $status)>{{ $status }}</option>
                            @endforeach
                        </select>
                        @error('status')
                            <p class="form-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="mb-5">
                        <label for="progress" class="form-label">Progress: <span id="progress-value">{{ old('progress', $task->progress) }}</span>%</label>
                        {{-- A slider from 0 to 100 in steps of 5; app.js shows the number while sliding --}}
                        <input id="progress" name="progress" type="range" min="0" max="100" step="5"
                               value="{{ old('progress', $task->progress) }}" class="w-full accent-brand-600">
                        @error('progress')
                            <p class="form-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <button type="submit" class="btn btn-primary w-full">Save progress</button>
                </form>
            @else
                <p class="mt-5 rounded-lg bg-soft p-3 text-sm text-gray-600">
                    This task is {{ strtolower($task->status) }}, so the progress cannot be changed now.
                </p>
            @endif
        </div>

        {{-- 4. Hand in the finished work (plan Day 31): a short note and the link to the work --}}
        @if ($task->memberCanUpdate())
            <div class="card border-t-4 border-t-purple-500 p-6">
                <h2 class="font-semibold text-gray-900">Submit for review</h2>
                <p class="mb-5 mt-1 text-sm text-gray-500">When the work is finished, send it to the admin.</p>
                {{-- enctype="multipart/form-data": needed to send files --}}
                <form method="POST" action="{{ route('team.tasks.submit', $task) }}" enctype="multipart/form-data" novalidate
                      onsubmit="return confirm('Submit this task for review?')">
                    @csrf
                    <x-form-textarea label="Short note" name="note" rows="3" hint="What did you do? Anything the admin should check?" />
                    <x-form-input label="Link to the work (optional if you attach files)" name="work_link" type="url" placeholder="https://drive.google.com/..." />

                    {{-- Files the admin may show to the customer (e.g. pictures of the design) --}}
                    <div class="mb-5">
                        <label for="work_attachments" class="form-label">Work files</label>
                        <p class="-mt-0.5 mb-2 text-xs text-gray-500">Pictures, PDF or Word. The admin may show these to the customer.</p>
                        <input id="work_attachments" type="file" name="attachments[]" multiple accept=".pdf,.doc,.docx,.txt,.jpg,.jpeg,.png,.webp" class="block w-full text-sm text-gray-600">
                        @if ($errors->has('attachments') || $errors->has('attachments.*'))
                            <p class="form-error">{{ $errors->first('attachments') ?: $errors->first('attachments.*') }}</p>
                        @endif
                    </div>

                    {{-- Only for the admin: never shown to the customer --}}
                    <div class="mb-5 rounded-xl border border-gray-200 bg-gray-50 p-4">
                        <p class="flex items-center gap-1.5 text-sm font-semibold text-gray-900"><x-icon name="lock" class="h-4 w-4" /> Only for the admin</p>
                        <p class="mb-3 mt-0.5 text-xs text-gray-500">The customer never sees these, e.g. source files, passwords, problems you found.</p>
                        <x-form-textarea label="Note for the admin (optional)" name="private_note" rows="2" />
                        <label for="private_attachments" class="form-label">Files for the admin (optional)</label>
                        <input id="private_attachments" type="file" name="private_attachments[]" multiple accept=".pdf,.doc,.docx,.txt,.jpg,.jpeg,.png,.webp" class="block w-full text-sm text-gray-600">
                        @if ($errors->has('private_attachments') || $errors->has('private_attachments.*'))
                            <p class="form-error">{{ $errors->first('private_attachments') ?: $errors->first('private_attachments.*') }}</p>
                        @endif
                    </div>
                    <button type="submit" class="btn btn-primary w-full"><x-icon name="check-circle" class="h-4 w-4" /> Submit work</button>
                </form>
            </div>
        @endif
        </div>
    </div>
@endsection
