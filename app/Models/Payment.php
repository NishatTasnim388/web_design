<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One payment attempt (Transaction Record pattern). */
class Payment extends Model
{
    public const TYPE_ADVANCE = 'advance';
    public const TYPE_FINAL = 'final';

    public const PENDING = 'Pending';
    public const PAID = 'Paid';
    public const FAILED = 'Failed';

    protected $fillable = [
        'order_id', 'type', 'amount', 'status', 'transaction_id', 'gateway_response', 'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'gateway_response' => 'array',
            'paid_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
