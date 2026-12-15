<?php

namespace App\Http\Controllers\Web;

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

        return back()->with('success', 'Your message was sent.');
    }
}
