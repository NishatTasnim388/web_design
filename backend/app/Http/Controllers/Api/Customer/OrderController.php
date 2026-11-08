<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\StoreOrderRequest;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Orders from the customer's side.
 * Only routes with auth:sanctum + role:customer reach this controller.
 */
class OrderController extends Controller
{
    /**
     * GET /api/customer/orders — the logged-in customer's own orders, newest first (requirement 6.8).
     * where('customer_id', ...) makes sure a customer never sees another customer's orders.
     */
    public function index(Request $request): JsonResponse
    {
        $orders = Order::with('service:id,name')
            ->where('customer_id', $request->user()->id)
            ->latest()->orderByDesc('id') // newest first; id breaks a tie
            ->get()
            ->map(fn (Order $order) => $this->listItem($order));

        return response()->json(['data' => $orders]);
    }

    /**
     * POST /api/customer/orders — the customer places a new order (requirement 6.3).
     * Price and deadline stay empty: only the admin sets them later (business rule 8.1).
     */
    public function store(StoreOrderRequest $request): JsonResponse
    {
        $order = Order::create([
            ...$request->validated(),                 // only the 4 checked fields
            'customer_id' => $request->user()->id,    // always the logged-in customer, never from the form
            'status' => Order::PENDING,               // every new order starts as Pending
        ]);

        $order->load('service:id,name');

        return response()->json([
            'message' => 'Your order has been placed. We will review it and send you a price and deadline.',
            'order' => [
                'id' => $order->id,
                'service' => $order->service->name,
                'status' => $order->status,
                'created_at' => $order->created_at,
            ],
        ], 201);
    }

    /**
     * POST /api/customer/orders/{order}/accept — the customer accepts the price and deadline.
     * Offered -> Accepted. Payment can only be requested after this (requirement 6.3, rule 8.1).
     */
    public function accept(Request $request, Order $order): JsonResponse
    {
        return $this->answerOffer($request, $order, Order::ACCEPTED,
            'Offer accepted. The next step is the 30% advance payment.');
    }

    /** POST /api/customer/orders/{order}/decline — the customer says no to the offer. Offered -> Cancelled. */
    public function decline(Request $request, Order $order): JsonResponse
    {
        return $this->answerOffer($request, $order, Order::CANCELLED,
            'You declined the offer. The order is cancelled.');
    }

    /** Shared steps for accept and decline. */
    private function answerOffer(Request $request, Order $order, string $newStatus, string $message): JsonResponse
    {
        // Someone else's order: answer 404, as if it did not exist (do not even admit it is there).
        if ((int) $order->customer_id !== (int) $request->user()->id) {
            return response()->json(['message' => 'Not found.'], 404);
        }

        // State Machine rule: only an Offered order can be accepted or declined.
        if ($order->status !== Order::OFFERED) {
            return response()->json([
                'message' => "This order is {$order->status}. Only an order with an offer can be answered.",
            ], 422);
        }

        $order->update(['status' => $newStatus]);

        return response()->json(['message' => $message, 'data' => $this->listItem($order)]);
    }

    /** One order as the My Orders page shows it (used by index, accept and decline). */
    private function listItem(Order $order): array
    {
        $order->loadMissing('service:id,name');

        return [
            'id' => $order->id,
            'service' => $order->service->name,
            'status' => $order->status,
            'budget_idea' => $order->budget_idea,
            'price' => $order->price,                       // null until the admin sends an offer
            'deadline' => $order->deadline?->toDateString(), // null until the admin sends an offer
            // The two payments, worked out on the server from Order::ADVANCE_PERCENT (30%).
            'advance_amount' => $order->price ? $order->advanceAmount() : null,
            'final_amount' => $order->price ? $order->finalAmount() : null,
            'rejection_reason' => $order->rejection_reason,
            'created_at' => $order->created_at->toDateString(),
        ];
    }
}
