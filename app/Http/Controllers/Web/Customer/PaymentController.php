<?php

namespace App\Http\Controllers\Web\Customer;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Services\BkashService;
use App\Services\SslCommerzService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * The CUSTOMER starts a payment (requirement 6.4).
 * Only routes with auth + role:customer reach this controller.
 *
 *   advance()         POST /customer/orders/{id}/pay-advance          30% advance with SSLCOMMERZ
 *   advanceBkash()    POST /customer/orders/{id}/pay-bkash            30% advance with bKash
 *   bkashCallback()   GET  /customer/payments/{id}/bkash-callback     bKash sends the customer back here
 *
 * After SSLCOMMERZ, the customer goes to PaymentCallbackController (routes/api.php).
 * After bKash, the customer comes back to bkashCallback() below (a normal GET, so the login stays).
 */
class PaymentController extends Controller
{
    /** Creates a Pending payment for 30% of the price and sends the customer to the SSLCOMMERZ page. */
    public function advance(Request $request, Order $order, SslCommerzService $gateway): RedirectResponse
    {
        // 1 + 2. Owner and status checks (see canPayAdvance below).
        $error = $this->canPayAdvance($request, $order);
        if ($error) {
            return back()->with('error', $error);
        }

        // 3. The Store ID and password must be in the .env file.
        if (! $gateway->isConfigured()) {
            return back()->with('error', 'Online payment is not set up yet. Please try again later.');
        }

        // 4. Save a Pending payment with a unique transaction ID.
        $payment = $this->newAdvancePayment($order);

        // 5. Ask SSLCOMMERZ for a payment page.
        try {
            $paymentUrl = $gateway->startSession($payment, $order);
        } catch (RuntimeException $e) {
            $this->markFailed($payment, ['error' => $e->getMessage()]);

            return back()->with('error', 'Could not open the payment page. Please try again.');
        }

        // 6. Leave our website and go to the SSLCOMMERZ payment page.
        return redirect()->away($paymentUrl);
    }

    /** Same as advance(), but the customer pays on the bKash page. */
    public function advanceBkash(Request $request, Order $order, BkashService $bkash): RedirectResponse
    {
        // 1 + 2. Owner and status checks.
        $error = $this->canPayAdvance($request, $order);
        if ($error) {
            return back()->with('error', $error);
        }

        // 3. The bKash keys must be in the .env file.
        if (! $bkash->isConfigured()) {
            return back()->with('error', 'bKash payment is not set up yet. Please try again later.');
        }

        // 4. Save a Pending payment with a unique transaction ID.
        $payment = $this->newAdvancePayment($order);

        // 5. Ask bKash for a payment page. bKash will send the customer back to bkashCallback().
        try {
            $callbackUrl = route('customer.payments.bkash-callback', $payment);
            $result = $bkash->createPayment($payment, $callbackUrl);
        } catch (RuntimeException $e) {
            $this->markFailed($payment, ['error' => $e->getMessage()]);

            return back()->with('error', 'Could not open the bKash page. Please try again.');
        }

        // 6. Remember bKash's paymentID, so the callback can check it is the same payment.
        $payment->gateway_response = ['paymentID' => $result['paymentID']];
        $payment->save();

        // 7. Leave our website and go to the bKash payment page.
        return redirect()->away($result['bkashURL']);
    }

    /**
     * bKash sends the customer back here: ?paymentID=...&status=success|failure|cancel
     * We believe "success" only after executePayment() says Completed.
     */
    public function bkashCallback(Request $request, Payment $payment, BkashService $bkash): RedirectResponse
    {
        // 1. Only the owner of the order can see this.
        if ($payment->order->customer_id != $request->user()->id) {
            abort(404);
        }

        // 2. Already confirmed earlier (e.g. the page was refreshed): do nothing twice.
        if ($payment->status == Payment::PAID) {
            return $this->backToOrders('success', $payment->order_id);
        }

        // 3. The paymentID in the address must be the one we saved in advanceBkash().
        $savedId = null;
        if (is_array($payment->gateway_response) && isset($payment->gateway_response['paymentID'])) {
            $savedId = $payment->gateway_response['paymentID'];
        }
        if ($payment->status != Payment::PENDING || ! $savedId || $request->query('paymentID') != $savedId) {
            return $this->backToOrders('failed', $payment->order_id);
        }

        // 4. The customer cancelled, or the payment failed on the bKash page.
        $status = $request->query('status');
        if ($status == 'cancel') {
            $this->markFailed($payment, $request->query());

            return $this->backToOrders('cancelled', $payment->order_id);
        }
        if ($status != 'success') {
            $this->markFailed($payment, $request->query());

            return $this->backToOrders('failed', $payment->order_id);
        }

        // 5. Ask bKash to finish the payment, then check the answer matches THIS payment.
        $answer = $bkash->executePayment($savedId);
        if (! $this->isGenuineBkash($answer, $payment)) {
            $this->markFailed($payment, $answer ?? ['error' => 'bKash did not complete the payment.']);

            return $this->backToOrders('failed', $payment->order_id);
        }

        // 6. Payment -> Paid and order -> Advance Paid, together.
        $payment->markAsPaid($answer);

        return $this->backToOrders('success', $payment->order_id);
    }

    // ---------------------------------------------------------------------
    // Helper methods (used only inside this controller)
    // ---------------------------------------------------------------------

    /** Returns an error message, or null when this customer may pay the advance now. */
    private function canPayAdvance(Request $request, Order $order): ?string
    {
        // Only the owner of the order can pay for it.
        if ($order->customer_id != $request->user()->id) {
            abort(404);
        }

        // Business rule 8.1: payment only after the customer has accepted the offer.
        if ($order->status != Order::ACCEPTED) {
            return 'This order is '.$order->status.'. The advance can be paid only after you accept the offer.';
        }

        return null;
    }

    /** Saves a Pending 30% payment with a unique transaction ID, e.g. WDC-12-AB12CD34EF. */
    private function newAdvancePayment(Order $order): Payment
    {
        $payment = new Payment();
        $payment->order_id = $order->id;
        $payment->type = Payment::TYPE_ADVANCE;
        $payment->amount = $order->advanceAmount();
        $payment->status = Payment::PENDING;
        $payment->transaction_id = 'WDC-'.$order->id.'-'.Str::upper(Str::random(10));
        $payment->save();

        return $payment;
    }

    /** True only if bKash's answer is for THIS invoice, THIS amount, in BDT. */
    private function isGenuineBkash(?array $answer, Payment $payment): bool
    {
        if (! $answer) {
            return false;
        }
        if (($answer['merchantInvoiceNumber'] ?? null) != $payment->transaction_id) {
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

    private function markFailed(Payment $payment, array $details): void
    {
        $payment->status = Payment::FAILED;
        $payment->gateway_response = $details;
        $payment->save();
    }

    /** My Orders page with the result, e.g. /customer/orders?payment=success&order=5 */
    private function backToOrders(string $result, int $orderId): RedirectResponse
    {
        return redirect()->route('customer.orders.index', ['payment' => $result, 'order' => $orderId]);
    }
}
