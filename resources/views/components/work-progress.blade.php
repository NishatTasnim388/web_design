{{--
    The work on the customer's website: overall progress and every part (task) with its status.
    Use:  <x-work-progress :project="$order->project" :tasks="$tasks" />
    Only the task title, due date and status are shown. The team's notes, files and names stay inside the company.
--}}
@props(['project', 'tasks'])

@php
    $done = $tasks->where('status', \App\Models\Task::APPROVED)->count();
    $percent = $project->progress();
@endphp

<div class="card p-6">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h2 class="font-semibold text-gray-900">Work on your website</h2>
            <p class="mt-1 text-sm text-gray-500">Started {{ $project->start_date->format('d M Y') }}</p>
        </div>
        @if ($tasks->isNotEmpty())
            <span class="rounded-full bg-brand-50 px-3 py-1 text-sm font-semibold text-brand-700">{{ $done }} of {{ $tasks->count() }} parts done</span>
        @endif
    </div>

    @if ($tasks->isEmpty())
        <div class="mt-4 flex items-start gap-3 rounded-xl bg-soft p-4 text-sm text-gray-600">
            <x-icon name="clock" class="mt-0.5 h-5 w-5 shrink-0 text-gray-400" />
            <p>Our team is planning the work now. Each part of your website will show up here, so you can follow it step by step.</p>
        </div>
    @else
        <x-progress-bar :value="$percent" class="mt-4" />

        <ul class="mt-5 divide-y divide-line">
            @foreach ($tasks as $task)
                @php [$label, $color] = $task->customerStatus(); @endphp
                <li class="flex items-center justify-between gap-3 py-3">
                    <div class="flex min-w-0 items-center gap-3">
                        @if ($task->status == \App\Models\Task::APPROVED)
                            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-green-100 text-green-600"><x-icon name="check" class="h-4 w-4" /></span>
                        @else
                            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-gray-100 text-xs font-semibold text-gray-500">{{ $loop->iteration }}</span>
                        @endif
                        <div class="min-w-0">
                            <p class="font-medium text-gray-900">{{ $task->title }}</p>
                            <p class="text-xs text-gray-500">Planned by {{ $task->due_date->format('d M Y') }}</p>
                        </div>
                    </div>
                    <span class="shrink-0 whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-medium {{ $color }}">{{ $label }}</span>
                </li>
            @endforeach
        </ul>
    @endif
</div>
