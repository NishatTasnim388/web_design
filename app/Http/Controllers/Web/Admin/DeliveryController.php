<?php

namespace App\Http\Controllers\Web\Admin;

use App\Models\Alert;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DeliverOrderRequest;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;

/**
 * The ADMIN delivers the finished website (plan Day 35, business rule: delivery only after full payment).
 *
 *   store()  POST /admin/orders/{id}/deliver
 *
 * Order::canBeDelivered() is true only when the order is "Fully Paid" and the 70% payment is verified as Paid.
 * The order then becomes "Completed" and the customer sees the delivery link.
 */
class DeliveryController extends Controller
{
    /** Deliver the finished website: Fully Paid -> Completed, and save the delivery link for the customer. */
    public function store(DeliverOrderRequest $request, Order $order): RedirectResponse
    {
        if ($order->hasUnfinishedTasks()) {
            return back()->with('error', 'Some tasks of this project are not approved yet. Finish them before the delivery.');
        }

        if (! $order->canBeDelivered()) {
            return back()->with('error', 'The website can be delivered only after the full payment is received.');
        }

        $order->delivery_link = $request->delivery_link;
        $order->status = Order::COMPLETED;
        $order->save();

        Alert::send($order->customer_id, 'Your website (order #'.$order->id.') is delivered.', route('customer.orders.show', $order, false));

        return back()->with('success', 'Delivered. '.$order->customer->name.' can now open the final website.');
    }
}
