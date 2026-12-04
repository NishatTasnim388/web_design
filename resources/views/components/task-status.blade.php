{{--
    A small coloured label for a task status, e.g. "In Progress".
    Use:  <x-task-status :task="$task" />
    The colour comes from Task::STATUS_COLORS (app/Models/Task.php).
--}}
@props(['task'])

<span class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-semibold {{ $task->statusColor() }}">
    <span class="h-1.5 w-1.5 rounded-full bg-current opacity-70"></span>
    {{ $task->status }}
</span>
