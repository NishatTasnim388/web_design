<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A piece of finished work the admin shows to the customer (e.g. the UI/UX design of the home page).
 * The customer answers "Looks good" or "Changes needed", and the customer, the admin and the
 * team member of the task can reply below it (WorkUpdateComment).
 */
class WorkUpdate extends Model
{
    public const WAITING = 'Waiting';
    public const LOOKS_GOOD = 'Looks good';
    public const CHANGES_NEEDED = 'Changes needed';

    /** Colours of the status label. */
    public const STATUS_COLORS = [
        self::WAITING => 'bg-amber-100 text-amber-800',
        self::LOOKS_GOOD => 'bg-green-100 text-green-800',
        self::CHANGES_NEEDED => 'bg-red-100 text-red-700',
    ];

    protected $fillable = ['task_id', 'shared_by', 'message', 'link', 'status', 'answer', 'answered_at', 'forwarded_at'];

    protected function casts(): array
    {
        return [
            'answered_at' => 'datetime',
            'forwarded_at' => 'datetime',
        ];
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    public function sharer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'shared_by');
    }

    /** The files the admin chose to show (never an admin-only file). */
    public function files(): BelongsToMany
    {
        return $this->belongsToMany(OrderAttachment::class, 'work_update_files');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(WorkUpdateComment::class)->orderBy('id');
    }

    public function order(): Order
    {
        return $this->task->project->order;
    }

    public function statusColor(): string
    {
        return self::STATUS_COLORS[$this->status];
    }

    /**
     * Updates the admin should look at: changes not sent to the team member yet, or a customer
     * reply nobody of us has answered. Only for running orders. (Customer feedback page and its number.)
     */
    public static function needingAttention(): \Illuminate\Support\Collection
    {
        return self::with(['task.project.order.customer', 'task.assignee', 'files', 'comments.author', 'comments.files'])
            ->whereHas('task.project.order', function ($q) {
                $q->whereNotIn('status', [Order::COMPLETED, Order::CANCELLED, Order::REJECTED]);
            })
            ->orderByDesc('id')
            ->get()
            ->filter(fn ($update) => $update->needsAdminAttention())
            ->values();
    }

    public function needsAdminAttention(): bool
    {
        $last = $this->comments->last();

        return $this->needsForwarding() || ($last && $last->author->isCustomer());
    }

    /** When the customer last did something here: answered, or wrote a reply. */
    public function lastCustomerActivity(): ?\Illuminate\Support\Carbon
    {
        $reply = $this->comments->filter(fn ($c) => $c->author->isCustomer())->max('created_at');

        return collect([$this->answered_at, $reply])->filter()->max();
    }

    /** The customer asked for changes and the admin has not sent them to the team member yet. */
    public function needsForwarding(): bool
    {
        return $this->status == self::CHANGES_NEEDED && ! $this->forwarded_at;
    }

    /**
     * Who may read this update and write below it?
     *   admin         every update
     *   customer      updates of his or her own order
     *   team member   updates of his or her own task
     */
    public function canBeSeenBy(User $user): bool
    {
        if ($user->isAdmin()) {
            return true;
        }
        if ($user->isCustomer()) {
            return $this->order()->customer_id == $user->id;
        }

        return $this->task->assigned_to == $user->id;
    }
}
