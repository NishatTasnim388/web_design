<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ApproveOrderRequest;
use App\Http\Requests\Admin\RejectOrderRequest;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Orders from the admin's side: see all orders and review new ones (requirement 6.3).
 * Only routes with auth:sanctum + role:admin reach this controller.
 */
class OrderController extends Controller
{
    /** GET /api/admin/orders?status=Pending — all orders, newest first, optionally one status only. */
    public function index(Request $request): JsonResponse
    {
        $request->validate(['status' => ['nullable', Rule::in(Order::STATUSES)]]);

        $orders = Order::with(['service:id,name', 'customer:id,name'])
            ->when($request->status, fn ($query, $status) => $query->where('status', $status))
            ->latest()->orderByDesc('id')
            ->get()
            ->map(fn (Order $order) => [
                'id' => $order->id,
                'customer' => $order->customer->name,
                'service' => $order->service->name,
                'status' => $order->status,
                'price' => $order->price,
                'deadline' => $order->deadline?->toDateString(),
                'created_at' => $order->created_at->toDateString(),
            ]);

        return response()->json(['data' => $orders]);
    }

    /**
     * GET /api/admin/orders/{order} — everything the admin needs to review one order.
     * {order} is "route model binding": Laravel finds the order by id, or returns 404.
     */
    public function show(Order $order): JsonResponse
    {
        return response()->json(['data' => $this->details($order)]);
    }

    /** POST /api/admin/orders/{order}/approve — send a price and deadline offer. Pending -> Offered. */
    public function approve(ApproveOrderRequest $request, Order $order): JsonResponse
    {
        if ($error = $this->mustBePending($order)) {
            return $error;
        }

        $order->update([
            'price' => $request->price,
            'deadline' => $request->deadline,
            'status' => Order::OFFERED,
        ]);

        return response()->json([
            'message' => 'Offer sent. The customer can now accept the price and deadline.',
            'data' => $this->details($order),
        ]);
    }

    /** POST /api/admin/orders/{order}/reject — reject with a reason. Pending -> Rejected. */
    public function reject(RejectOrderRequest $request, Order $order): JsonResponse
    {
        if ($error = $this->mustBePending($order)) {
            return $error;
        }

        $order->update([
            'rejection_reason' => $request->rejection_reason,
            'status' => Order::REJECTED,
        ]);

        return response()->json([
            'message' => 'Order rejected. The customer will see the reason.',
            'data' => $this->details($order),
        ]);
    }

    /**
     * State Machine rule: only a Pending order can be approved or rejected.
     * Returns an error response, or null when the order may be reviewed.
     */
    private function mustBePending(Order $order): ?JsonResponse
    {
        if ($order->status === Order::PENDING) {
            return null;
        }

        return response()->json([
            'message' => "This order is already {$order->status}. Only Pending orders can be reviewed.",
        ], 422);
    }

    /** The full order, used by show, approve and reject. */
    private function details(Order $order): array
    {
        $order->loadMissing(['service:id,name', 'customer:id,name,email,phone']);

        return [
            'id' => $order->id,
            'status' => $order->status,
            'service' => $order->service->name,
            'customer' => $order->customer->only(['id', 'name', 'email', 'phone']),
            'requirements' => $order->requirements,
            'reference_links' => $order->reference_links,
            'budget_idea' => $order->budget_idea,
            'price' => $order->price,
            'deadline' => $order->deadline?->toDateString(),
            'rejection_reason' => $order->rejection_reason,
            'created_at' => $order->created_at->toDateString(),
        ];
    }
}
