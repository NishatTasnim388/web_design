<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One time a team member handed in a task: a short note and a link to the finished work.
 * The admin then reviews it (reviewed_by, reviewed_at, review_result).
 */
class TaskSubmission extends Model
{
    public $timestamps = false; // only submitted_at is stored

    protected $fillable = [
        'task_id', 'submitted_by', 'note', 'private_note', 'work_link', 'submitted_at',
        'reviewed_by', 'reviewed_at', 'review_result',
    ];

    /** submitted_at and reviewed_at are date and time values. */
    protected function casts(): array
    {
        return [
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    /** The task that was handed in. */
    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    /** The team member who handed it in (submitted_by). */
    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    /** The admin who approved it or sent it back (reviewed_by); null until reviewed. */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /** True until the admin has approved it or asked for corrections. */
    public function isWaitingForReview(): bool
    {
        return $this->review_result === null;
    }

    /** The files handed in with this submission (shared ones and admin-only ones). */
    public function files(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(OrderAttachment::class);
    }
}
