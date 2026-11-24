<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Services\SslCommerzService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * SSLCOMMERZ sends the customer's browser here after the payment page (POST with tran_id, val_id ...).
 * These requests come without the customer's login, so we trust nothing from the browser:
 * a payment is confirmed only by asking SSLCOMMERZ directly (validate()).
 * At the end the customer is sent back to the "My Orders" page with ?payment=...
 *
 * These routes stay in routes/api.php on purpose: API routes keep no session and need no CSRF key.
 * SSLCOMMERZ's POST comes from another website, so it has neither; a web route would refuse it
 * and could even replace the customer's login cookie with an empty one.
 *
 *   success()  POST /api/payment/sslcommerz/success
 *   fail()     POST /api/payment/sslcommerz/fail
 *   cancel()   POST /api/payment/sslcommerz/cancel
 */
class PaymentCallbackController extends Controller
{
    /** The customer paid (says the browser). We check it with SSLCOMMERZ before believing it. */
    public function success(Request $request, SslCommerzService $gateway): RedirectResponse
    {
        // 1. Find our payment by its transaction ID.
        $payment = Payment::where('transaction_id', $request->input('tran_id'))->first();
        if (! $payment) {
            return $this->backToApp('failed', null);
        }

        // 2. Already confirmed earlier (e.g. the page was refreshed): do nothing twice.
        if ($payment->status == Payment::PAID) {
            return $this->backToApp('success', $payment->order_id);
        }

        // 3. Ask SSLCOMMERZ: is this payment really VALID?
        $answer = null;
        if ($request->input('val_id')) {
            $answer = $gateway->validate($request->input('val_id'));
        }

        // 4. It must be VALID, for THIS transaction, for THIS amount, in BDT.
        if (! $this->isGenuine($answer, $payment)) {
            $payment->status = Payment::FAILED;
            $payment->gateway_response = $answer;
            $payment->save();

            return $this->backToApp('failed', $payment->order_id);
        }

        // 5. Mark the payment Paid and the order Advance Paid together (see Payment::markAsPaid).
        $payment->markAsPaid($answer);

        return $this->backToApp('success', $payment->order_id);
    }

    /** The payment did not go through. */
    public function fail(Request $request): RedirectResponse
    {
        $orderId = $this->closePendingPayment($request);

        return $this->backToApp('failed', $orderId);
    }

    /** The customer pressed Cancel on the payment page. */
    public function cancel(Request $request): RedirectResponse
    {
        $orderId = $this->closePendingPayment($request);

        return $this->backToApp('cancelled', $orderId);
    }

    // ---------------------------------------------------------------------
    // Helper methods (used only inside this controller)
    // ---------------------------------------------------------------------

    /** True only if SSLCOMMERZ's answer matches our payment exactly. */
    private function isGenuine(?array $answer, Payment $payment): bool
    {
        if (! $answer) {
            return false;
        }
        if (($answer['tran_id'] ?? null) != $payment->transaction_id) {
            return false;
        }
        if (($answer['currency'] ?? null) != 'BDT') {
            return false;
        }
        // Compare money with a small tolerance (3000 and "3000.00" are the same).
        if (abs(($answer['amount'] ?? 0) - $payment->amount) > 0.01) {
            return false;
        }

        return true;
    }

    /** Marks a still-Pending payment as Failed. Returns its order id (or null). */
    private function closePendingPayment(Request $request): ?int
    {
        $payment = Payment::where('transaction_id', $request->input('tran_id'))->first();
        if (! $payment) {
            return null;
        }

        if ($payment->status == Payment::PENDING) {
            $payment->status = Payment::FAILED;
            $payment->gateway_response = $request->all();
            $payment->save();
        }

        return $payment->order_id;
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
