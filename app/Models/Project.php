<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Project extends Model
{
    protected $fillable = ['order_id', 'title', 'start_date'];

    protected function casts(): array
    {
        return ['start_date' => 'date'];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    /** True when every task of the project is approved (needed before Send Preview). */
    /** Average progress of all tasks, 0-100 (0 when there are no tasks yet). */
    public function progress(): int
    {
        return (int) round($this->tasks()->avg('progress') ?? 0);
    }

    public function allTasksApproved(): bool
    {
        return $this->tasks()->exists()
            && ! $this->tasks()->where('status', '!=', Task::APPROVED)->exists();
    }
}
