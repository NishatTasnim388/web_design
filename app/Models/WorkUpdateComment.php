<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** One reply below a work update (from the customer, the admin or the team member). */
class WorkUpdateComment extends Model
{
    protected $fillable = ['work_update_id', 'user_id', 'body'];

    public function workUpdate(): BelongsTo
    {
        return $this->belongsTo(WorkUpdate::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** Pictures added to the reply. */
    public function files(): HasMany
    {
        return $this->hasMany(OrderAttachment::class);
    }

    /**
     * The name shown to the reader. The customer sees "WebDesign team" for the admin and the
     * team members (our inside names stay inside); we see everybody's real name.
     */
    public function authorNameFor(User $reader): string
    {
        if ($reader->isCustomer() && ! $this->author->isCustomer()) {
            return config('company.name').' team';
        }

        return $this->author->name;
    }
}
