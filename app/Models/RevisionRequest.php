<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A customer's request to change something: feedback on a preview, or (any time after the work started)
 * a bug, a design change or a content change, with screenshots.
 * The admin gives it to a team member by making a task for it. Status: Open, then Resolved.
 */
class RevisionRequest extends Model
{
    /** What the customer can choose in the "Report a bug or ask for a change" form. */
    public const TYPES = ['Bug', 'Design change', 'Content change', 'Other'];

    /** The type of the older "I saw the preview and want changes" requests. */
    public const PREVIEW_FEEDBACK = 'Preview feedback';

    protected $fillable = ['order_id', 'type', 'comments', 'page_url', 'status'];

    /** The order (project) this request is about. */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** The tasks the admin made for this request (each has a team member). */
    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    /** The screenshots the customer added. */
    public function attachments(): HasMany
    {
        return $this->hasMany(OrderAttachment::class);
    }

    public function isResolved(): bool
    {
        return $this->status == 'Resolved';
    }

    /** What to show: Resolved, Assigned (a task exists) or Open (nobody has it yet). */
    public function statusLabel(): string
    {
        if ($this->isResolved()) {
            return 'Resolved';
        }
        if ($this->tasks->isNotEmpty()) {
            return 'Assigned';
        }

        return 'Open';
    }

    /** The team members who have a task for this request (names, no repeats). */
    public function assigneeNames(): array
    {
        $names = [];
        foreach ($this->tasks as $task) {
            if ($task->assignee && ! in_array($task->assignee->name, $names)) {
                $names[] = $task->assignee->name;
            }
        }

        return $names;
    }

    /** When every task of this request is Approved the request is done. */
    public function resolveIfAllTasksApproved(): void
    {
        $tasks = $this->tasks()->get();
        if ($tasks->isEmpty() || $tasks->where('status', '!=', Task::APPROVED)->isNotEmpty()) {
            return;
        }

        $this->status = 'Resolved';
        $this->save();
    }
}
