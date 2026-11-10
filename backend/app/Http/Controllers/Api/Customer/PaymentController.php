<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Services\SslCommerzService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * The CUSTOMER starts a payment (requirement 6.4).
 * Only routes with auth:sanctum + role:customer reach this controller.
 *
 *   advance()  POST /api/customer/orders/{id}/pay-advance   start the 30% advance payment
 */
class PaymentController extends Controller
{
    /**
     * Creates a Pending payment for 30% of the price and returns the SSLCOMMERZ page URL.
     * The React app then sends the customer to that page.
     */
    public function advance(Request $request, Order $order, SslCommerzService $gateway): JsonResponse
    {
        // 1. Only the owner of the order can pay for it.
        if ($order->customer_id != $request->user()->id) {
            return response()->json(['message' => 'Not found.'], 404);
        }

        // 2. Business rule 8.1: payment only after the customer has accepted the offer.
        if ($order->status != Order::ACCEPTED) {
            return response()->json([
                'message' => 'This order is '.$order->status.'. The advance can be paid only after you accept the offer.',
            ], 422);
        }

        // 3. The Store ID and password must be in the .env file.
        if (! $gateway->isConfigured()) {
            return response()->json(['message' => 'Online payment is not set up yet. Please try again later.'], 503);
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

            return response()->json(['message' => 'Could not open the payment page. Please try again.'], 502);
        }

        return response()->json(['payment_url' => $paymentUrl]);
    }
}
