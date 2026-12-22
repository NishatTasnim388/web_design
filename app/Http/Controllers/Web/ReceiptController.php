<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * A printable receipt for a PAID payment (in the browser: Print -> "Save as PDF").
 * Who may open it: the customer who owns the order, and the admin. Anyone else gets 404.
 * A payment that is not Paid has no receipt (404).
 *
 *   show()     GET /payments/{id}/receipt
 *   invoice()  GET /orders/{id}/invoice    the whole price, what is paid and what is due (same people)
 */
class ReceiptController extends Controller
{
    public function invoice(Request $request, Order $order): View
    {
        $user = $request->user();
        $allowed = $user->isAdmin() || ($user->isCustomer() && $order->customer_id == $user->id);

        // No price yet, or the order was closed: there is nothing to pay for.
        if (! $allowed || ! $order->price || in_array($order->status, [Order::REJECTED, Order::CANCELLED])) {
            abort(404);
        }

        return view('receipts.invoice', [
            'order' => $order->load(['customer', 'service']),
            'number' => 'INV-'.$order->created_at->format('Y').'-'.str_pad($order->id, 6, '0', STR_PAD_LEFT),
            'payments' => $order->payments()->where('status', Payment::PAID)->orderBy('paid_at')->get(),
        ]);
    }

    public function show(Request $request, Payment $payment): View
    {
        $user = $request->user();
        $order = $payment->order()->with(['customer', 'service'])->first();

        $allowed = $user->isAdmin() || ($user->isCustomer() && $order->customer_id == $user->id);
        if (! $allowed || $payment->status != Payment::PAID) {
            abort(404);
        }

        // The receipt number: R-2026-000012
        $number = 'R-'.$payment->paid_at->format('Y').'-'.str_pad($payment->id, 6, '0', STR_PAD_LEFT);

        return view('receipts.show', [
            'payment' => $payment,
            'order' => $order,
            'number' => $number,
            // How much of the price is paid after this payment, and what is left
            'paidTotal' => $order->payments()->where('status', Payment::PAID)->sum('amount'),
        ]);
    }
}
