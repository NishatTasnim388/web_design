<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Services\BkashService;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use RuntimeException;

/**
 * bKash sends the customer's browser here after the payment page:
 *
 *   GET /api/payment/bkash/callback/{transactionId}?paymentID=...&status=success|failure|cancel
 *
 * The browser can say anything, so "success" only means "now ask bKash". A payment becomes Paid only
 * when bKash itself answers Completed for this transaction, this amount, in BDT.
 * At the end the customer is sent back to the "My Orders" page with ?payment=...
 *
 * The route stays in routes/api.php on purpose: it needs no login and no session.
 */
class PaymentCallbackController extends Controller
{
    public function bkash(Request $request, string $transactionId, BkashService $bkash): RedirectResponse
    {
        // 1. Find our payment by its transaction ID.
        $payment = Payment::where('transaction_id', $transactionId)->first();
        if (! $payment) {
            return $this->backToApp('failed', null);
        }

        // 2. One callback at a time for an order: a double click or a refresh waits here for the first one.
        try {
            $result = Cache::lock('order-payment-'.$payment->order_id, 120)
                ->block(30, fn () => $this->finish($payment->refresh(), $request->query('status'), $bkash));
        } catch (LockTimeoutException $e) {
            $result = 'checking';
        }

        return $this->backToApp($result, $payment->order_id);
    }

    // ---------------------------------------------------------------------
    // Helper methods (used only inside this controller)
    // ---------------------------------------------------------------------

    /** Finishes the payment. Returns success, failed, cancelled or checking (the message on My Orders). */
    private function finish(Payment $payment, ?string $status, BkashService $bkash): string
    {
        // Already confirmed earlier (e.g. the page was refreshed): do nothing twice.
        if ($payment->status == Payment::PAID) {
            return 'success';
        }

        // Only a payment that is still open can be finished.
        $paymentId = $payment->gateway_response['paymentId'] ?? null;
        if ($payment->status != Payment::PENDING || ! $paymentId) {
            return 'failed';
        }

        try {
            if ($payment->gateway_response['unconfirmed'] ?? false) {
                // We already tried to take the money but never heard the result: only ask, do not take it again.
                $answer = $bkash->queryPayment($paymentId);
            } else {
                // The customer cancelled, or the PIN/OTP was wrong. We do not execute, so no money is taken.
                if ($status != 'success') {
                    $payment->markAsFailed(['status' => $status ?: 'unknown']);

                    return $status == 'cancel' ? 'cancelled' : 'failed';
                }

                // The customer had two payment pages open and already paid on the other one: do not take the money again.
                if (! $payment->isStillNeeded()) {
                    $payment->markAsFailed(['error' => 'Not executed: this step is already paid or the order has moved on.']);

                    return 'failed';
                }

                // Take the money. "unconfirmed" is saved first: if bKash does not answer (or our server stops
                // here), PaymentController asks bKash again before it lets the customer pay a second time.
                $payment->gateway_response = ['paymentId' => $paymentId, 'unconfirmed' => true];
                $payment->save();
                $answer = $bkash->executePayment($paymentId);
            }
        } catch (RuntimeException $e) {
            return 'checking'; // nobody knows yet if the money was taken: the payment stays Pending
        }

        // It must be Completed, for THIS transaction, for THIS amount, in BDT.
        if (! $answer || ! $bkash->matches($answer, $payment)) {
            $payment->markAsFailed(['answer' => $answer]);

            return 'failed';
        }

        // Payment -> Paid and the order moves on, together (see Payment::markAsPaid).
        $payment->markAsPaid($answer);

        return 'success';
    }

    /** Sends the browser to the My Orders page, e.g. http://127.0.0.1:8000/customer/orders?payment=success&order=5 */
    private function backToApp(string $result, ?int $orderId): RedirectResponse
    {
        $url = url('/customer/orders').'?payment='.$result;
        if ($orderId) {
            $url = $url.'&order='.$orderId;
        }

        return redirect()->away($url);
    }
}
