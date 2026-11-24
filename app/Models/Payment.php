<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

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

    /**
     * Payment -> Paid and order -> Advance Paid, both or neither. Used by SSLCOMMERZ and bKash.
     * DB::beginTransaction() ... DB::commit(): if anything fails in between, DB::rollBack() undoes it all.
     */
    public function markAsPaid(array $gatewayAnswer): void
    {
        DB::beginTransaction();

        try {
            // lockForUpdate: if two "success" calls arrive at the same moment, the second one waits
            // here, then sees "Paid" and stops, so nothing is updated twice.
            $payment = Payment::where('id', $this->id)->lockForUpdate()->first();

            if ($payment->status != self::PAID) {
                $payment->status = self::PAID;
                $payment->paid_at = now();
                $payment->gateway_response = $gatewayAnswer;
                $payment->save();

                // Business rule 8.2: work begins only after a successful 30% advance.
                $order = $payment->order;
                if ($payment->type == self::TYPE_ADVANCE && $order->status == Order::ACCEPTED) {
                    $order->status = Order::ADVANCE_PAID;
                    $order->save();
                }
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }
    }
}
