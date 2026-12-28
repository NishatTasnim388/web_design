<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Task extends Model
{
    public const TO_DO = 'To Do';
    public const IN_PROGRESS = 'In Progress';
    public const SUBMITTED = 'Submitted';
    public const CORRECTION_NEEDED = 'Correction Needed';
    public const APPROVED = 'Approved';

    public const STATUSES = [
        self::TO_DO, self::IN_PROGRESS, self::SUBMITTED, self::CORRECTION_NEEDED, self::APPROVED,
    ];

    /** The statuses a team member can choose himself or herself. "Submitted" is set by submitting the work (plan Day 31). */
    public const MEMBER_STATUSES = [self::TO_DO, self::IN_PROGRESS];

    /** Tailwind colours for the status label. */
    public const STATUS_COLORS = [
        self::TO_DO => 'bg-gray-100 text-gray-700',
        self::IN_PROGRESS => 'bg-sky-100 text-sky-800',
        self::SUBMITTED => 'bg-purple-100 text-purple-800',
        self::CORRECTION_NEEDED => 'bg-amber-100 text-amber-800',
        self::APPROVED => 'bg-green-100 text-green-800',
    ];

    /**
     * The status in the customer's words, with its colour. The customer does not need
     * our inside steps: a task sent back for corrections is simply still "In progress".
     */
    public const CUSTOMER_STATUSES = [
        self::TO_DO => ['Not started', 'bg-gray-100 text-gray-700'],
        self::IN_PROGRESS => ['In progress', 'bg-sky-100 text-sky-800'],
        self::SUBMITTED => ['Being checked', 'bg-purple-100 text-purple-800'],
        self::CORRECTION_NEEDED => ['In progress', 'bg-sky-100 text-sky-800'],
        self::APPROVED => ['Done', 'bg-green-100 text-green-800'],
    ];

    /** Everything the admin's task card shows. with(Task::CARD_DATA) loads it in one go, so the page stays fast. */
    public const CARD_DATA = [
        'assignee',
        'submissions.submitter', 'submissions.reviewer', 'submissions.files',
        'workUpdates.files', 'workUpdates.comments.author', 'workUpdates.comments.files',
    ];

    protected $fillable = [
        'project_id', 'assigned_to', 'title', 'description', 'due_date',
        'status', 'progress', 'correction_note', 'revision_request_id', 'has_news', 'news_text',
    ];

    /** due_date is a date, progress a whole number (0 to 100). */
    protected function casts(): array
    {
        return [
            'due_date' => 'date',
            'progress' => 'integer',
            'has_news' => 'boolean',
        ];
    }

    /** Notify the team member: remember what is new. News the member has not opened yet is kept. */
    public function tellMember(string $text): void
    {
        $this->news_text = $this->has_news ? $this->news_text."\n".$text : $text;
        $this->has_news = true;
        $this->save();
    }

    /** [label, colour classes] of this task's status for the customer. */
    public function customerStatus(): array
    {
        return self::CUSTOMER_STATUSES[$this->status];
    }

    /** Colour classes for this task's status label. */
    public function statusColor(): string
    {
        return self::STATUS_COLORS[$this->status];
    }

    /** The thick coloured left edge of a task card; a late task gets red. */
    public function statusAccent(): string
    {
        $accents = [
            self::TO_DO => 'border-l-gray-400',
            self::IN_PROGRESS => 'border-l-sky-500',
            self::SUBMITTED => 'border-l-purple-500',
            self::CORRECTION_NEEDED => 'border-l-amber-500',
            self::APPROVED => 'border-l-green-500',
        ];

        if ($this->isOverdue()) {
            return 'border-l-4 border-l-red-500';
        }

        return 'border-l-4 '.$accents[$this->status];
    }

    /** Past the due date and not finished yet. */
    public function isOverdue(): bool
    {
        return $this->status != self::APPROVED && $this->due_date->isPast() && ! $this->due_date->isToday();
    }

    /** May the team member change the progress now? Not while the work is waiting for review or done. */
    public function memberCanUpdate(): bool
    {
        return in_array($this->status, [self::TO_DO, self::IN_PROGRESS, self::CORRECTION_NEEDED]);
    }

    /** The project this task belongs to. */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /** The team member who has this task (assigned_to). */
    /** The customer's change request this task was made for (empty for normal tasks). */
    public function revisionRequest(): BelongsTo
    {
        return $this->belongsTo(RevisionRequest::class);
    }

    /** The files (PDF, Word, pictures) the admin attached to this task. Only the admin and the team member see them. */
    /** The brief files the admin gave with the task (not the files handed in, not reply pictures). */
    public function attachments(): HasMany
    {
        return $this->hasMany(OrderAttachment::class)->whereNull('task_submission_id')->whereNull('work_update_comment_id');
    }

    /** The work of this task shown to the customer, newest first. */
    public function workUpdates(): HasMany
    {
        return $this->hasMany(WorkUpdate::class)->orderByDesc('id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    /** Every time the member handed in this task (a task can be submitted again after corrections). */
    public function submissions(): HasMany
    {
        return $this->hasMany(TaskSubmission::class);
    }

    /** The newest submission (the one the admin has to review), or null. */
    public function latestSubmission(): HasOne
    {
        return $this->hasOne(TaskSubmission::class)->latestOfMany();
    }
}
