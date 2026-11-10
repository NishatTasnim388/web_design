<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ApproveOrderRequest;
use App\Http\Requests\Admin\RejectOrderRequest;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Orders from the ADMIN's side: see all orders and review new ones (requirement 6.3).
 * Only routes with auth:sanctum + role:admin reach this controller.
 *
 *   index()   GET  /api/admin/orders?status=Pending   all orders (optional filter)
 *   show()    GET  /api/admin/orders/{id}             one order with all details
 *   approve() POST /api/admin/orders/{id}/approve     send price + deadline (Pending -> Offered)
 *   reject()  POST /api/admin/orders/{id}/reject      reject with a reason (Pending -> Rejected)
 */
class OrderController extends Controller
{
    /** All orders, newest first. ?status=Pending shows only one status. */
    public function index(Request $request): JsonResponse
    {
        $status = $request->input('status');

        // A wrong status name in the filter is a mistake (422).
        if ($status && ! in_array($status, Order::STATUSES)) {
            return response()->json(['message' => 'The selected status is invalid.'], 422);
        }

        // with([...]) loads the customer and service of every order in one go (eager loading).
        $query = Order::with(['customer', 'service'])->orderBy('id', 'desc');
        if ($status) {
            $query->where('status', $status);
        }
        $orders = $query->get();

        $result = [];
        foreach ($orders as $order) {
            $result[] = [
                'id' => $order->id,
                'customer' => $order->customer->name,
                'service' => $order->service->name,
                'status' => $order->status,
                'price' => $order->price,
                'deadline' => $order->deadline ? $order->deadline->toDateString() : null,
                'created_at' => $order->created_at->toDateString(),
            ];
        }

        return response()->json(['data' => $result]);
    }

    /**
     * One order with everything the admin needs to review it.
     * "Order $order" = route model binding: Laravel finds the order by the {order} id in the URL,
     * or answers 404 by itself if there is no such order.
     */
    public function show(Order $order): JsonResponse
    {
        return response()->json(['data' => $this->orderDetails($order)]);
    }

    /** Approve: save the price and deadline and send the offer. Pending -> Offered. */
    public function approve(ApproveOrderRequest $request, Order $order): JsonResponse
    {
        if ($order->status != Order::PENDING) {
            return $this->alreadyReviewed($order);
        }

        $order->price = $request->price;
        $order->deadline = $request->deadline;
        $order->status = Order::OFFERED;
        $order->save();

        return response()->json([
            'message' => 'Offer sent. The customer can now accept the price and deadline.',
            'data' => $this->orderDetails($order),
        ]);
    }

    /** Reject: save the reason. Pending -> Rejected. */
    public function reject(RejectOrderRequest $request, Order $order): JsonResponse
    {
        if ($order->status != Order::PENDING) {
            return $this->alreadyReviewed($order);
        }

        $order->rejection_reason = $request->rejection_reason;
        $order->status = Order::REJECTED;
        $order->save();

        return response()->json([
            'message' => 'Order rejected. The customer will see the reason.',
            'data' => $this->orderDetails($order),
        ]);
    }

    // ---------------------------------------------------------------------
    // Helper methods (used only inside this controller)
    // ---------------------------------------------------------------------

    /** The full order, used by show, approve and reject. */
    private function orderDetails(Order $order): array
    {
        $customer = $order->customer;

        return [
            'id' => $order->id,
            'status' => $order->status,
            'service' => $order->service->name,
            'customer' => [
                'id' => $customer->id,
                'name' => $customer->name,
                'email' => $customer->email,
                'phone' => $customer->phone,
            ],
            'requirements' => $order->requirements,
            'reference_links' => $order->reference_links,
            'budget_idea' => $order->budget_idea,
            'price' => $order->price,
            'deadline' => $order->deadline ? $order->deadline->toDateString() : null,
            'rejection_reason' => $order->rejection_reason,
            'created_at' => $order->created_at->toDateString(),
        ];
    }

    /** State Machine rule: only a Pending order can be approved or rejected. */
    private function alreadyReviewed(Order $order): JsonResponse
    {
        return response()->json([
            'message' => 'This order is already '.$order->status.'. Only Pending orders can be reviewed.',
        ], 422);
    }
}
