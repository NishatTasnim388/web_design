<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * The ADMIN confirms a payment that the customer made by hand (cash). Only the admin can do this.
 * After the confirmation the payment becomes Paid and the order moves on, exactly like after a bKash payment.
 *
 *   confirmCash()  POST /admin/payments/{id}/confirm
 */
class PaymentController extends Controller
{
    public function confirmCash(Request $request, Payment $payment): RedirectResponse
    {
        if ($payment->method != Payment::METHOD_CASH || $payment->status != Payment::PENDING) {
            return back()->with('error', 'This payment is not waiting for a cash confirmation.');
        }

        // The order must still wait for exactly this payment (30% when Accepted, 70% when Preview Approved).
        if (! $payment->isStillNeeded()) {
            $payment->markAsFailed(['error' => 'Not confirmed: this step is already paid or the order has moved on.']);

            return back()->with('error', 'This step of the order is already paid or has moved on, so the cash payment was closed.');
        }

        $payment->markAsPaid(['cash' => true, 'confirmed_by' => $request->user()->id]);

        return back()->with('success', 'Cash payment of '.number_format($payment->amount).' BDT confirmed. The order moved on.');
    }
}
