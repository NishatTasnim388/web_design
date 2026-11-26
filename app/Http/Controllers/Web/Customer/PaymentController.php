<?php

namespace App\Http\Controllers\Web\Customer;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Services\SslCommerzService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * The CUSTOMER starts a payment on the SSLCOMMERZ page (requirement 6.4).
 * On that page the customer can pay by card, bKash, Nagad or internet banking.
 * Only routes with auth + role:customer reach this controller.
 *
 *   advance()       POST /customer/orders/{id}/pay-advance   30% advance
 *   finalPayment()  POST /customer/orders/{id}/pay-final     70% final payment
 *
 * Which payment is allowed when (business rules 8.1 and 8.2):
 *   advance (30%)  only when the order is Accepted          -> after paying: Advance Paid
 *   final   (70%)  only when the order is Preview Approved  -> after paying: Fully Paid
 *
 * After paying, SSLCOMMERZ sends the customer to PaymentCallbackController (routes/api.php),
 * which checks the payment and sends the customer back to My Orders.
 */
class PaymentController extends Controller
{
    /** 30% advance. */
    public function advance(Request $request, Order $order, SslCommerzService $gateway): RedirectResponse
    {
        return $this->pay($request, $order, $gateway, Payment::TYPE_ADVANCE);
    }

    /** 70% final payment. */
    public function finalPayment(Request $request, Order $order, SslCommerzService $gateway): RedirectResponse
    {
        return $this->pay($request, $order, $gateway, Payment::TYPE_FINAL);
    }

    // ---------------------------------------------------------------------
    // Helper methods (used only inside this controller)
    // ---------------------------------------------------------------------

    /** Creates a Pending payment of this type and sends the customer to the SSLCOMMERZ page. */
    private function pay(Request $request, Order $order, SslCommerzService $gateway, string $type): RedirectResponse
    {
        // 1 + 2. Owner, status and "not paid already" checks (see canPay below).
        $error = $this->canPay($request, $order, $type);
        if ($error) {
            return back()->with('error', $error);
        }

        // 3. The Store ID and password must be in the .env file.
        if (! $gateway->isConfigured()) {
            return back()->with('error', 'Online payment is not set up yet. Please try again later.');
        }

        // 4. Save a Pending payment with a unique transaction ID.
        $payment = $this->newPayment($order, $type);

        // 5. Ask SSLCOMMERZ for a payment page.
        try {
            $paymentUrl = $gateway->startSession($payment, $order);
        } catch (RuntimeException $e) {
            $payment->status = Payment::FAILED;
            $payment->gateway_response = ['error' => $e->getMessage()];
            $payment->save();

            return back()->with('error', 'Could not open the payment page. Please try again.');
        }

        // 6. Leave our website and go to the SSLCOMMERZ payment page.
        return redirect()->away($paymentUrl);
    }

    /** Returns an error message, or null when this customer may make this payment now. */
    private function canPay(Request $request, Order $order, string $type): ?string
    {
        // Only the owner of the order can pay for it.
        if ($order->customer_id != $request->user()->id) {
            abort(404);
        }

        // Business rule 8.1: the 30% advance only after the customer has accepted the offer.
        if ($type == Payment::TYPE_ADVANCE && $order->status != Order::ACCEPTED) {
            return 'This order is '.$order->status.'. The advance can be paid only after you accept the offer.';
        }

        // Business rule 8.2: the 70% final payment only after the customer has approved the preview.
        if ($type == Payment::TYPE_FINAL && $order->status != Order::PREVIEW_APPROVED) {
            return 'This order is '.$order->status.'. The final payment can be made only after you approve the preview.';
        }

        // Never take the same payment twice.
        $alreadyPaid = $order->payments()->where('type', $type)->where('status', Payment::PAID)->exists();
        if ($alreadyPaid) {
            return 'This payment has already been made.';
        }

        return null;
    }

    /**
     * Saves a Pending payment with a unique transaction ID, e.g. WDC-12-AB12CD34EF.
     * advance = 30% of the price, final = the other 70%.
     */
    private function newPayment(Order $order, string $type): Payment
    {
        $payment = new Payment();
        $payment->order_id = $order->id;
        $payment->type = $type;
        if ($type == Payment::TYPE_ADVANCE) {
            $payment->amount = $order->advanceAmount();
        } else {
            $payment->amount = $order->finalAmount();
        }
        $payment->status = Payment::PENDING;
        $payment->transaction_id = 'WDC-'.$order->id.'-'.Str::upper(Str::random(10));
        $payment->save();

        return $payment;
    }
}
