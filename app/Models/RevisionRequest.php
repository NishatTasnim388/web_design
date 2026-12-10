<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RevisionRequest extends Model
{
    protected $fillable = ['order_id', 'comments', 'status'];

    /** The order whose preview the customer wants changed. */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
