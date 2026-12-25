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

    {{-- Step guide: what the admin does in this project, and where it stands now --}}
    @php
        $hasTasks = $tasks->isNotEmpty();
        $allApproved = $hasTasks && $tasks->every(fn ($t) => $t->status == 'Approved');
        $previewSent = ! in_array($order->status, ['Advance Paid']);
        $guide = [
            ['Add tasks', 'Split the work and give each task to a team member.', $hasTasks],
            ['Review the work', 'Team members submit; you approve or send it back.', $allApproved || $previewSent],
            ['Send the preview', 'When every task is approved, send the link to the customer.', $previewSent],
        ];
        // The first step that is not done yet is the one to do now
        $nowStep = null;
        foreach ($guide as $i => $step) {
            if (! $step[2]) { $nowStep = $i; break; }
        }
    @endphp
    <ol class="mb-6 grid gap-3 sm:grid-cols-3">
        @foreach ($guide as $i => [$name, $text, $isDone])
            <li class="flex items-start gap-3 rounded-xl border p-4 {{ $isDone ? 'border-green-200 bg-green-50/60' : ($i === $nowStep ? 'border-brand-300 bg-brand-50 ring-2 ring-brand-100' : 'border-line bg-white') }}">
                @if ($isDone)
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-green-500 text-white"><x-icon name="check" class="h-4 w-4" /></span>
                @else
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-sm font-bold {{ $i === $nowStep ? 'bg-brand-600 text-white' : 'bg-gray-100 text-gray-500' }}">{{ $i + 1 }}</span>
                @endif
                <div class="min-w-0">
                    <p class="font-semibold text-gray-900">{{ $name }} @if ($i === $nowStep)<span class="ml-1 rounded-full bg-brand-600 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-white">Now</span>@endif</p>
                    <p class="mt-0.5 text-xs leading-relaxed text-gray-500">{{ $text }}</p>
                </div>
            </li>
        @endforeach
    </ol>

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

    {{-- Send the preview to the customer (plan Day 33): shown only when every task is approved (the step guide above says so before) --}}
    @if ($project->canSendPreview())
        <div id="send-preview" class="card mb-6 scroll-mt-24 border-t-4 border-t-cyan-500 p-5 sm:p-6">
            <h2 class="font-semibold text-gray-900">Send the preview to the customer</h2>
                <p class="mb-4 mt-1 text-sm text-gray-500">Every task is approved. Add the link where {{ $order->customer->name }} can see the website.</p>
                <form method="POST" action="{{ route('admin.projects.send-preview', $project) }}" novalidate class="grid items-start gap-x-4 sm:grid-cols-[1fr_auto]">
                    @csrf
                    <x-form-input label="Preview link" name="preview_link" type="url" placeholder="https://preview.example.com" />
                    <button type="submit" class="btn btn-primary w-full sm:mt-7 sm:w-auto">Send preview</button>
                </form>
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
                <x-admin-task-card :task="$task" :order="$order" />
            @empty
                <div class="card px-6 py-14 text-center">
                    <x-icon name="tasks" class="mx-auto h-10 w-10 text-gray-300" />
                    <p class="mt-3 font-medium text-gray-700">No tasks yet</p>
                    <p class="mt-1 text-sm text-gray-500">Use <strong>Suggest tasks</strong> to get a ready list for this kind of website, or add the first task with the form.</p>
                    <a href="{{ route('admin.tasks.suggest', $project) }}" class="btn btn-primary mt-4"><x-icon name="sparkles" class="h-4 w-4" /> Suggest tasks</a>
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
        {{-- id="add-task": the "Add tasks" step links here. With no tasks yet it comes first on a phone. --}}
        <div id="add-task" class="card h-fit border-t-4 border-t-orange-400 p-6 {{ $hasTasks ? '' : 'order-first lg:order-none' }}">
            <h2 class="font-semibold text-gray-900">Add task</h2>
            <p class="mb-5 mt-1 text-sm text-gray-500">Each task goes to one team member.</p>
            @if (! $project->canGetTasks())
                <p class="rounded-lg bg-soft p-3 text-sm text-gray-600">This website is delivered, so no new task can be added here. For a bug or a change after delivery, use the <a href="{{ route('admin.revisions.index') }}" class="font-semibold underline">Customer feedback page</a>.</p>
            @else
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
                                    {{ $member->name }}{{ $member->skill ? ' · ' . $member->skill : '' }} · {{ $member->open_tasks_count }} open {{ $member->open_tasks_count == 1 ? 'task' : 'tasks' }}
                                </option>
                            @endforeach
                        </select>
                        @error('assigned_to')
                            <p class="form-error">{{ $message }}</p>
                        @enderror
                        <p class="mt-1.5 text-xs text-gray-500">"open tasks" = tasks the member has not finished yet. Choose someone with fewer.</p>
                    </div>

                    <button type="submit" class="btn btn-primary w-full"><x-icon name="plus" class="h-4 w-4" /> Add task</button>
                </form>
            @endif
            @endif
        </div>
    </div>
@endsection
