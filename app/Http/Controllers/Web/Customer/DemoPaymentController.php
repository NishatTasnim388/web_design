<?php

namespace App\Http\Controllers\Web\Customer;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The DEMO payment page: a clearly labelled simulation of a payment page. No money moves.
 * It lets us show the whole workflow without the bKash sandbox. It works only when PAYMENT_DEMO=true in .env.
 * After "Pay" the payment becomes Paid in the same way as after a real bKash payment (Payment::markAsPaid).
 *
 *   show()    GET  /customer/payments/{id}/demo
 *   pay()     POST /customer/payments/{id}/demo/pay
 *   cancel()  POST /customer/payments/{id}/demo/cancel
 */
class DemoPaymentController extends Controller
{
    public function show(Request $request, Payment $payment): View|RedirectResponse
    {
        if ($redirect = $this->notAllowed($request, $payment)) {
            return $redirect;
        }

        return view('customer.payments.demo', ['payment' => $payment, 'order' => $payment->order->load('service')]);
    }

    public function pay(Request $request, Payment $payment): RedirectResponse
    {
        if ($redirect = $this->notAllowed($request, $payment)) {
            return $redirect;
        }

        // The customer had two pages open and already paid on the other one: do not pay twice.
        if (! $payment->isStillNeeded()) {
            $payment->markAsFailed(['error' => 'Not paid: this step is already paid or the order has moved on.']);

            return $this->back('failed', $payment);
        }

        $payment->markAsPaid(['demo' => true, 'note' => 'Demo payment, no real money']);

        return $this->back('success', $payment);
    }

    public function cancel(Request $request, Payment $payment): RedirectResponse
    {
        if ($redirect = $this->notAllowed($request, $payment)) {
            return $redirect;
        }

        $payment->markAsFailed(['status' => 'cancel']);

        return $this->back('cancelled', $payment);
    }

    // ---------------------------------------------------------------------
    // Helper methods (used only inside this controller)
    // ---------------------------------------------------------------------

    /** null when this customer may use this demo page now, otherwise where to send the browser. */
    private function notAllowed(Request $request, Payment $payment): ?RedirectResponse
    {
        // Someone else's payment, or not a demo payment: 404
        if ($payment->order->customer_id != $request->user()->id || $payment->method != Payment::METHOD_DEMO) {
            abort(404);
        }

        if (! config('services.demo_payment')) {
            return redirect()->route('customer.orders.show', $payment->order)->with('error', 'Demo payment is switched off.');
        }

        // Only a payment that is still open
        if ($payment->status != Payment::PENDING) {
            return $this->back($payment->status == Payment::PAID ? 'success' : 'failed', $payment);
        }

        return null;
    }

    /** The same message place as the bKash payments: My Orders with ?payment=... */
    private function back(string $result, Payment $payment): RedirectResponse
    {
        return redirect(url('/customer/orders').'?payment='.$result.'&order='.$payment->order_id);
    }
}
