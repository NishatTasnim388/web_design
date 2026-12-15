<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** The rating and comment of a customer for a delivered order. */
class Review extends Model
{
    protected $fillable = ['order_id', 'user_id', 'rating', 'comment', 'is_public'];

    protected function casts(): array
    {
        return ['is_public' => 'boolean'];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** The first name only, for the public website: "Rahim Uddin" -> "Rahim". */
    public function publicName(): string
    {
        return explode(' ', trim($this->author->name))[0];
    }
}
