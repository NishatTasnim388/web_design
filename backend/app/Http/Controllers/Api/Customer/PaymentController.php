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
 * The customer starts a payment (requirement 6.4).
 * Only routes with auth:sanctum + role:customer reach this controller.
 */
class PaymentController extends Controller
{
    /**
     * POST /api/customer/orders/{order}/pay-advance
     * Creates a Pending payment for 30% of the price and returns the SSLCOMMERZ page URL.
     * The React app then sends the customer to that page.
     */
    public function advance(Request $request, Order $order, SslCommerzService $gateway): JsonResponse
    {
        if ((int) $order->customer_id !== (int) $request->user()->id) {
            return response()->json(['message' => 'Not found.'], 404);
        }

        // Business rule 8.1: payment only after the customer has accepted the offer.
        if ($order->status !== Order::ACCEPTED) {
            return response()->json([
                'message' => "This order is {$order->status}. The advance can be paid only after you accept the offer.",
            ], 422);
        }

        if (! $gateway->isConfigured()) {
            return response()->json(['message' => 'Online payment is not set up yet. Please try again later.'], 503);
        }

        // Every attempt gets its own record and a unique transaction ID (Transaction Record pattern).
        $payment = Payment::create([
            'order_id' => $order->id,
            'type' => Payment::TYPE_ADVANCE,
            'amount' => $order->advanceAmount(),
            'status' => Payment::PENDING,
            'transaction_id' => 'WDC-'.$order->id.'-'.Str::upper(Str::random(10)),
        ]);

        try {
            $url = $gateway->startSession($payment, $order);
        } catch (RuntimeException $e) {
            $payment->update(['status' => Payment::FAILED, 'gateway_response' => ['error' => $e->getMessage()]]);

            return response()->json(['message' => 'Could not open the payment page. Please try again.'], 502);
        }

        return response()->json(['payment_url' => $url]);
    }
}
