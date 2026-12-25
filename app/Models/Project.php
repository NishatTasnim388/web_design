<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Project extends Model
{
    protected $fillable = ['order_id', 'title', 'start_date'];

    /** start_date is read as a date. */
    protected function casts(): array
    {
        return ['start_date' => 'date'];
    }

    /** The order this project belongs to (one project per order). */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** The tasks of this project (one or more). */
    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    /** Average progress of all tasks, 0-100 (0 when there are no tasks yet). */
    public function progress(): int
    {
        return (int) round($this->tasks()->avg('progress') ?? 0);
    }

    /** True when every task of the project is approved (needed before Send Preview). */
    public function allTasksApproved(): bool
    {
        return $this->tasks()->exists()
            && ! $this->tasks()->where('status', '!=', Task::APPROVED)->exists();
    }

    /**
     * May the admin send the preview now? (plan Day 33)
     * Only while the work is going on (Advance Paid), when every task is approved,
     * and when every change the customer asked for was given to a team member (or closed by the admin).
     */
    public function canSendPreview(): bool
    {
        return $this->order->status == Order::ADVANCE_PAID
            && $this->allTasksApproved()
            && ! $this->order->hasUnassignedRequests();
    }

    /** New tasks can be added only while the order is running (not after delivery). */
    public function canGetTasks(): bool
    {
        return in_array($this->order->status, Order::PROJECT_STATUSES);
    }
}
