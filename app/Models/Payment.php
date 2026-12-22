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

    // How the customer pays: bKash sandbox, a labelled demo (no money), or by hand (cash, the admin confirms)
    public const METHOD_BKASH = 'bkash';
    public const METHOD_DEMO = 'demo';
    public const METHOD_CASH = 'cash';

    public const METHOD_LABELS = [
        self::METHOD_BKASH => 'bKash',
        self::METHOD_DEMO => 'Demo (no real money)',
        self::METHOD_CASH => 'Cash (by hand)',
    ];

    public const PENDING = 'Pending';
    public const PAID = 'Paid';
    public const FAILED = 'Failed';

    protected $fillable = [
        'order_id', 'type', 'method', 'amount', 'status', 'transaction_id', 'gateway_response', 'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'gateway_response' => 'array',
            'paid_at' => 'datetime',
        ];
    }

    /** The order this payment belongs to. */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** The method as a readable word, e.g. "Cash (by hand)". */
    public function methodLabel(): string
    {
        return self::METHOD_LABELS[$this->method] ?? 'bKash';
    }

    /** Payment -> Failed. The bKash payment ID is kept, so the attempt can still be looked up at bKash. */
    public function markAsFailed(array $details): void
    {
        $this->status = self::FAILED;
        $this->gateway_response = array_filter([
            'paymentId' => $this->gateway_response['paymentId'] ?? null,
            ...$details,
        ]);
        $this->save();
    }

    /** True while the order waits for exactly this payment: 30% when Accepted, 70% when Preview Approved. */
    public function isStillNeeded(): bool
    {
        $waitingStatus = $this->type == self::TYPE_ADVANCE ? Order::ACCEPTED : Order::PREVIEW_APPROVED;

        return $this->order()->value('status') == $waitingStatus
            && ! self::where('order_id', $this->order_id)->where('type', $this->type)->where('status', self::PAID)->exists();
    }

    /**
     * Payment -> Paid and the order moves on, both or neither. Used after bKash has confirmed the payment.
     *   advance (30%) paid: Accepted         -> Advance Paid
     *   final   (70%) paid: Preview Approved -> Fully Paid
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
                $project = null;
                if ($payment->type == self::TYPE_ADVANCE && $order->status == Order::ACCEPTED) {
                    $order->status = Order::ADVANCE_PAID;
                    $order->save();

                    // The project starts by itself, so the admin can go straight to adding tasks
                    $project = $order->startProject();
                }

                // Business rule 8.2: delivery only after the full payment (the 70% after the preview).
                if ($payment->type == self::TYPE_FINAL && $order->status == Order::PREVIEW_APPROVED) {
                    $order->status = Order::FULLY_PAID;
                    $order->save();
                }

                // Notifications (inside the if: only the first time)
                if ($project) {
                    Alert::sendToAdmins(number_format($payment->amount).' BDT advance paid for order #'.$order->id.'. The project is ready: add the tasks.', route('admin.projects.show', $project, false));
                    Alert::send($order->customer_id, 'We received your payment of '.number_format($payment->amount).' BDT. Work on your website has started.', route('customer.orders.show', $order, false));
                } else {
                    Alert::sendToAdmins(number_format($payment->amount).' BDT paid for order #'.$order->id.'.', route('admin.orders.show', $order, false));
                    Alert::send($order->customer_id, 'We received your payment of '.number_format($payment->amount).' BDT.', route('customer.orders.show', $order, false));
                }
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }
    }
}
