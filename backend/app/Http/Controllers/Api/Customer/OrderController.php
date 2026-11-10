<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\StoreOrderRequest;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Orders from the CUSTOMER's side.
 * Only routes with auth:sanctum + role:customer reach this controller.
 *
 *   index()   GET  /api/customer/orders               my orders
 *   show()    GET  /api/customer/orders/{id}          one order with details + payments
 *   store()   POST /api/customer/orders               place a new order
 *   accept()  POST /api/customer/orders/{id}/accept   accept the price and deadline
 *   decline() POST /api/customer/orders/{id}/decline  say no to the offer
 */
class OrderController extends Controller
{
    /** My orders, newest first (requirement 6.8). */
    public function index(Request $request): JsonResponse
    {
        // Only orders of the logged-in customer: nobody can see another customer's orders.
        // with('service') loads every order's service in ONE extra query (eager loading).
        $orders = Order::with('service')
            ->where('customer_id', $request->user()->id)
            ->orderBy('id', 'desc')
            ->get();

        $result = [];
        foreach ($orders as $order) {
            $result[] = $this->orderData($order);
        }

        return response()->json(['data' => $result]);
    }

    /** One of my orders with all details and its payments (Order Detail page). */
    public function show(Request $request, Order $order): JsonResponse
    {
        if ($order->customer_id != $request->user()->id) {
            return $this->notFound();
        }

        return response()->json(['data' => $this->orderDetails($order)]);
    }

    /**
     * Place a new order (requirement 6.3).
     * StoreOrderRequest has already checked the form before this method runs.
     */
    public function store(StoreOrderRequest $request): JsonResponse
    {
        $order = new Order();
        $order->customer_id = $request->user()->id; // always the logged-in customer, never from the form
        $order->service_id = $request->service_id;
        $order->requirements = $request->requirements;
        $order->reference_links = $request->reference_links;
        $order->budget_idea = $request->budget_idea;
        $order->status = Order::PENDING;            // every new order starts as Pending
        $order->save();
        // Price and deadline stay empty: only the admin sets them (business rule 8.1).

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

    /** Accept the offer: Offered -> Accepted. Payment can be requested only after this. */
    public function accept(Request $request, Order $order): JsonResponse
    {
        if ($order->customer_id != $request->user()->id) {
            return $this->notFound();
        }

        if ($order->status != Order::OFFERED) {
            return $this->notAnOffer($order);
        }

        $order->status = Order::ACCEPTED;
        $order->save();

        return response()->json([
            'message' => 'Offer accepted. The next step is the 30% advance payment.',
            'data' => $this->orderDetails($order),
        ]);
    }

    /** Decline the offer: Offered -> Cancelled. */
    public function decline(Request $request, Order $order): JsonResponse
    {
        if ($order->customer_id != $request->user()->id) {
            return $this->notFound();
        }

        if ($order->status != Order::OFFERED) {
            return $this->notAnOffer($order);
        }

        $order->status = Order::CANCELLED;
        $order->save();

        return response()->json([
            'message' => 'You declined the offer. The order is cancelled.',
            'data' => $this->orderDetails($order),
        ]);
    }

    // ---------------------------------------------------------------------
    // Helper methods (used only inside this controller)
    // ---------------------------------------------------------------------

    /** One order as the My Orders page shows it. */
    private function orderData(Order $order): array
    {
        // Price and deadline are empty until the admin sends an offer.
        $deadline = null;
        $advanceAmount = null;
        $finalAmount = null;

        if ($order->price) {
            $deadline = $order->deadline->toDateString();
            $advanceAmount = $order->advanceAmount(); // 30%
            $finalAmount = $order->finalAmount();     // 70%
        }

        return [
            'id' => $order->id,
            'service' => $order->service->name,
            'status' => $order->status,
            'budget_idea' => $order->budget_idea,
            'price' => $order->price,
            'deadline' => $deadline,
            'advance_amount' => $advanceAmount,
            'final_amount' => $finalAmount,
            'rejection_reason' => $order->rejection_reason,
            'created_at' => $order->created_at->toDateString(),
        ];
    }

    /** orderData() plus the long texts and the payment history, for the Order Detail page. */
    private function orderDetails(Order $order): array
    {
        $data = $this->orderData($order);
        $data['requirements'] = $order->requirements;
        $data['reference_links'] = $order->reference_links;

        $data['payments'] = [];
        foreach ($order->payments as $payment) {
            $data['payments'][] = [
                'type' => $payment->type,             // advance or final
                'amount' => $payment->amount,
                'status' => $payment->status,         // Pending, Paid or Failed
                'transaction_id' => $payment->transaction_id,
                'date' => $payment->created_at->toDateString(),
            ];
        }

        return $data;
    }

    /** Someone else's order: we answer "not found", so we do not even admit it exists. */
    private function notFound(): JsonResponse
    {
        return response()->json(['message' => 'Not found.'], 404);
    }

    /** State Machine rule: only an Offered order can be accepted or declined. */
    private function notAnOffer(Order $order): JsonResponse
    {
        return response()->json([
            'message' => 'This order is '.$order->status.'. Only an order with an offer can be answered.',
        ], 422);
    }
}
