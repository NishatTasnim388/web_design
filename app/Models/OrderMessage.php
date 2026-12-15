<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One message in the conversation of an order. */
class OrderMessage extends Model
{
    protected $fillable = ['order_id', 'user_id', 'body'];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** Who wrote it. */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
