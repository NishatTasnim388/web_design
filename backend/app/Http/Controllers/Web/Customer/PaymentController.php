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
 * The CUSTOMER starts a payment (requirement 6.4).
 * Only routes with auth + role:customer reach this controller.
 *
 *   advance()  POST /customer/orders/{id}/pay-advance   start the 30% advance payment
 *
 * After paying, SSLCOMMERZ sends the customer to PaymentCallbackController (routes/api.php),
 * which checks the payment and sends the customer back to My Orders.
 */
class PaymentController extends Controller
{
    /** Creates a Pending payment for 30% of the price and sends the customer to the SSLCOMMERZ page. */
    public function advance(Request $request, Order $order, SslCommerzService $gateway): RedirectResponse
    {
        // 1. Only the owner of the order can pay for it.
        if ($order->customer_id != $request->user()->id) {
            abort(404);
        }

        // 2. Business rule 8.1: payment only after the customer has accepted the offer.
        if ($order->status != Order::ACCEPTED) {
            return back()->with('error', 'This order is '.$order->status.'. The advance can be paid only after you accept the offer.');
        }

        // 3. The Store ID and password must be in the .env file.
        if (! $gateway->isConfigured()) {
            return back()->with('error', 'Online payment is not set up yet. Please try again later.');
        }

        // 4. Save a Pending payment with a unique transaction ID, e.g. WDC-12-AB12CD34EF.
        $payment = new Payment();
        $payment->order_id = $order->id;
        $payment->type = Payment::TYPE_ADVANCE;
        $payment->amount = $order->advanceAmount();
        $payment->status = Payment::PENDING;
        $payment->transaction_id = 'WDC-'.$order->id.'-'.Str::upper(Str::random(10));
        $payment->save();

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
}
