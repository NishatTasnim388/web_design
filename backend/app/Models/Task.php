<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Task extends Model
{
    public const TO_DO = 'To Do';
    public const IN_PROGRESS = 'In Progress';
    public const SUBMITTED = 'Submitted';
    public const CORRECTION_NEEDED = 'Correction Needed';
    public const APPROVED = 'Approved';

    protected $fillable = [
        'project_id', 'assigned_to', 'title', 'description', 'due_date',
        'status', 'progress', 'correction_note',
    ];

    protected function casts(): array
    {
        return [
            'due_date' => 'date',
            'progress' => 'integer',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(TaskSubmission::class);
    }
}
