<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ApproveOrderRequest;
use App\Http\Requests\Admin\RejectOrderRequest;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Orders from the ADMIN's side (Blade pages): see all orders and review new ones (requirement 6.3).
 * Only routes with auth + role:admin reach this controller.
 *
 *   index()    GET  /admin/orders?status=Pending   all orders (optional status filter)
 *   show()     GET  /admin/orders/{id}             one order + the review forms
 *   approve()  POST /admin/orders/{id}/approve     send price + deadline (Pending -> Offered)
 *   reject()   POST /admin/orders/{id}/reject      reject with a reason (Pending -> Rejected)
 */
class OrderController extends Controller
{
    /** All orders, newest first. ?status=Pending shows only one status. */
    public function index(Request $request): View|RedirectResponse
    {
        $status = $request->query('status');

        // A wrong status name in the address: show all orders with a message.
        if ($status && ! in_array($status, Order::STATUSES)) {
            return redirect()->route('admin.orders.index')->with('error', 'The selected status is invalid.');
        }

        // with([...]) loads the customer and service of every order in one go (eager loading).
        $query = Order::with(['customer', 'service'])->orderBy('id', 'desc');
        if ($status) {
            $query->where('status', $status);
        }

        return view('admin.orders.index', [
            'orders' => $query->get(),
            'status' => $status,
            'statuses' => Order::STATUSES,
        ]);
    }

    /** One order with everything the admin needs to review it. */
    public function show(Order $order): View
    {
        return view('admin.orders.show', [
            'order' => $order,
        ]);
    }

    /** Approve: save the price and deadline and send the offer. Pending -> Offered. */
    public function approve(ApproveOrderRequest $request, Order $order): RedirectResponse
    {
        if ($order->status != Order::PENDING) {
            return $this->alreadyReviewed($order);
        }

        $order->price = $request->price;
        $order->deadline = $request->deadline;
        $order->status = Order::OFFERED;
        $order->save();

        return back()->with('success', 'Offer sent. The customer can now accept the price and deadline.');
    }

    /** Reject: save the reason. Pending -> Rejected. */
    public function reject(RejectOrderRequest $request, Order $order): RedirectResponse
    {
        if ($order->status != Order::PENDING) {
            return $this->alreadyReviewed($order);
        }

        $order->rejection_reason = $request->rejection_reason;
        $order->status = Order::REJECTED;
        $order->save();

        return back()->with('success', 'Order rejected. The customer will see the reason.');
    }

    // ---------------------------------------------------------------------
    // Helper methods (used only inside this controller)
    // ---------------------------------------------------------------------

    /** State Machine rule: only a Pending order can be approved or rejected. */
    private function alreadyReviewed(Order $order): RedirectResponse
    {
        return back()->with('error', 'This order is already '.$order->status.'. Only Pending orders can be reviewed.');
    }
}
