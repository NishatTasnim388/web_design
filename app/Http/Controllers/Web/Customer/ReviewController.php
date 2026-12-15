<?php

namespace App\Http\Controllers\Web\Customer;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Review;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * The CUSTOMER rates the delivered website (1 to 5 stars) and may write a comment.
 * Only for the customer's own order, only when it is Completed, only once.
 * The review is shown on the public website only if the customer ticks the box (first name only).
 *
 *   store()  POST /customer/orders/{id}/review
 */
class ReviewController extends Controller
{
    public function store(Request $request, Order $order): RedirectResponse
    {
        // Someone else's order: 404
        if ($order->customer_id != $request->user()->id) {
            abort(404);
        }

        if ($order->status != Order::COMPLETED) {
            return back()->with('error', 'You can write a review after your website is delivered.');
        }

        if ($order->review()->exists()) {
            return back()->with('error', 'You have already written a review for this order.');
        }

        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ], [
            'rating.required' => 'Please choose how many stars you give.',
            'rating.between' => 'Please choose from 1 to 5 stars.',
        ]);

        $review = new Review();
        $review->order_id = $order->id;
        $review->user_id = $request->user()->id;
        $review->rating = $data['rating'];
        $review->comment = $data['comment'] ?? null;
        $review->is_public = $request->boolean('is_public'); // a checkbox sends nothing when it is not ticked
        $review->save();

        return back()->with('success', 'Thank you for your review!');
    }
}
