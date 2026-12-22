<?php

namespace App\Http\Controllers\Web;

use App\Models\Alert;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Messages inside an order.
 * Who may write: the order's customer, the admin, and a team member who has a task on the order
 * (the same rule as for the order's files: Order::canBeSeenBy). Anyone else gets 404.
 *
 *   store()  POST /orders/{order}/messages
 */
class OrderMessageController extends Controller
{
    public function store(Request $request, Order $order): RedirectResponse
    {
        if (! $order->canBeSeenBy($request->user())) {
            abort(404);
        }

        $request->validate([
            'body' => ['required', 'string', 'min:2', 'max:2000'],
        ], [
            'body.required' => 'Please write your message.',
            'body.min' => 'The message is too short.',
        ]);

        $message = new OrderMessage();
        $message->order_id = $order->id;
        $message->user_id = $request->user()->id; // always the logged-in user
        $message->body = $request->body;
        $message->save();

        // Tell the other side
        if ($request->user()->id == $order->customer_id) {
            Alert::sendToAdmins($request->user()->name.' sent a message on order #'.$order->id.'.', route('admin.orders.show', $order, false));
        } else {
            Alert::send($order->customer_id, 'New message on your order #'.$order->id.'.', route('customer.orders.show', $order, false));
        }

        return back()->with('success', 'Your message was sent.');
    }
}
