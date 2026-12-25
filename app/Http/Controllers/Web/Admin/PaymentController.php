<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Services\BkashService;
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
    public function confirmCash(Request $request, Payment $payment, BkashService $bkash): RedirectResponse
    {
        if ($payment->method != Payment::METHOD_CASH || $payment->status != Payment::PENDING) {
            return back()->with('error', 'This payment is not waiting for a cash confirmation.');
        }

        // Did the customer also try bKash for this step, and we never heard the result? Ask bKash before taking cash.
        if ($bkash->settleUnconfirmed($payment->order, $payment->type) == 'unknown') {
            return back()->with('error', 'This customer also has a bKash payment that is still being checked. Please try again in a few minutes.');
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
