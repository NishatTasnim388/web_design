<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Services\SslCommerzService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * SSLCOMMERZ sends the customer's browser here after the payment page (POST with tran_id, val_id...).
 * There is no login token on these requests, so we trust nothing from the browser:
 * the payment is confirmed only by asking SSLCOMMERZ directly (validate()).
 * At the end the customer is sent back to the React "My Orders" page with ?payment=...
 */
class PaymentCallbackController extends Controller
{
    /** POST /api/payment/sslcommerz/success */
    public function success(Request $request, SslCommerzService $gateway): RedirectResponse
    {
        $payment = Payment::where('transaction_id', (string) $request->input('tran_id'))->first();
        if (! $payment) {
            return $this->backToApp('failed');
        }

        // Already confirmed earlier (e.g. the page was refreshed): do nothing twice.
        if ($payment->status === Payment::PAID) {
            return $this->backToApp('success', $payment->order_id);
        }

        $answer = $request->filled('val_id') ? $gateway->validate((string) $request->input('val_id')) : null;

        // The gateway must say VALID, for THIS transaction, THIS amount, in BDT.
        $isGenuine = $answer
            && ($answer['tran_id'] ?? null) === $payment->transaction_id
            && abs((float) ($answer['amount'] ?? 0) - (float) $payment->amount) < 0.01
            && ($answer['currency'] ?? null) === 'BDT';

        if (! $isGenuine) {
            $payment->update(['status' => Payment::FAILED, 'gateway_response' => $answer ?? $request->except('val_id')]);

            return $this->backToApp('failed', $payment->order_id);
        }

        // Payment and order change together, or not at all (database transaction).
        DB::transaction(function () use ($payment, $answer) {
            // lockForUpdate: if two "success" calls arrive at the same moment, the second one waits,
            // then sees Paid and stops, so the order is never updated twice.
            $payment = Payment::lockForUpdate()->find($payment->id);
            if ($payment->status === Payment::PAID) {
                return;
            }

            $payment->update([
                'status' => Payment::PAID,
                'paid_at' => now(),
                'gateway_response' => $answer,
            ]);

            // Business rule 8.2: work begins only after a successful 30% advance.
            if ($payment->type === Payment::TYPE_ADVANCE && $payment->order->status === Order::ACCEPTED) {
                $payment->order->update(['status' => Order::ADVANCE_PAID]);
            }
        });

        return $this->backToApp('success', $payment->order_id);
    }

    /** POST /api/payment/sslcommerz/fail — the payment did not go through. */
    public function fail(Request $request): RedirectResponse
    {
        return $this->closePending($request, 'failed');
    }

    /** POST /api/payment/sslcommerz/cancel — the customer pressed Cancel on the payment page. */
    public function cancel(Request $request): RedirectResponse
    {
        return $this->closePending($request, 'cancelled');
    }

    /** Marks a still-Pending payment as Failed and sends the customer back. */
    private function closePending(Request $request, string $result): RedirectResponse
    {
        $payment = Payment::where('transaction_id', (string) $request->input('tran_id'))->first();

        if ($payment && $payment->status === Payment::PENDING) {
            $payment->update(['status' => Payment::FAILED, 'gateway_response' => $request->all()]);
        }

        return $this->backToApp($result, $payment?->order_id);
    }

    /** Redirect to the React app, e.g. http://localhost:5173/customer/orders?payment=success&order=5 */
    private function backToApp(string $result, ?int $orderId = null): RedirectResponse
    {
        $query = http_build_query(array_filter(['payment' => $result, 'order' => $orderId]));

        return redirect()->away(rtrim(config('services.frontend_url'), '/').'/customer/orders?'.$query);
    }
}
