<?php

namespace App\Http\Controllers\Web\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\StoreOrderRequest;
use App\Models\Order;
use App\Models\OrderAttachment;
use App\Models\Service;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Orders from the CUSTOMER's side (Blade pages).
 * Only routes with auth + role:customer reach this controller.
 *
 *   index()    GET  /customer/orders               My Orders
 *   create()   GET  /customer/orders/new           Place Order form
 *   store()    POST /customer/orders               save the new order
 *   show()     GET  /customer/orders/{id}          Order Detail
 *   accept()   POST /customer/orders/{id}/accept   accept the price and deadline
 *   decline()  POST /customer/orders/{id}/decline  say no to the offer
 */
class OrderController extends Controller
{
    /** My orders, newest first (requirement 6.8). */
    public function index(Request $request): View
    {
        // Only the logged-in customer's orders. with('service') loads the services in one go.
        $orders = Order::with('service')
            ->where('customer_id', $request->user()->id)
            ->orderBy('id', 'desc')
            ->get();

        // After the payment page, SSLCOMMERZ sends the customer back here with
        // ?payment=success|failed|cancelled&order=5  (see PaymentCallbackController).
        $messages = [
            'success' => 'Payment successful. Thank you! Our team will start working on your website.',
            'failed' => 'The payment did not go through. No money was taken; you can try again.',
            'cancelled' => 'You cancelled the payment. You can pay whenever you are ready.',
        ];
        $payment = $request->query('payment');
        $paymentMessage = null;
        if (isset($messages[$payment])) {
            $paymentMessage = $messages[$payment];
        }

        return view('customer.orders.index', [
            'orders' => $orders,
            'payment' => $payment,
            'paymentMessage' => $paymentMessage,
            'paymentOrderId' => $request->query('order'),
        ]);
    }

    /** The Place Order form. "?service=2" in the address chooses that service in advance. */
    public function create(Request $request): View
    {
        $services = Service::where('is_active', true)->orderBy('id')->get();

        return view('customer.orders.create', [
            'services' => $services,
            'chosenServiceId' => $request->query('service'),
        ]);
    }

    /** Save a new order (requirement 6.3). StoreOrderRequest has already checked the form. */
    public function store(StoreOrderRequest $request): RedirectResponse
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

        // Save the attached files (if any) in a private folder for this order.
        foreach ($request->file('attachments', []) as $file) {
            $attachment = new OrderAttachment();
            $attachment->order_id = $order->id;
            $attachment->uploaded_by = $request->user()->id;
            $attachment->original_name = $file->getClientOriginalName();
            $attachment->path = $file->store('order-attachments/'.$order->id, 'local'); // random safe file name
            $attachment->mime_type = $file->getMimeType(); // what the file really is (read from its content)
            $attachment->size = $file->getSize();
            $attachment->save();
        }

        return redirect()
            ->route('customer.orders.show', $order)
            ->with('success', 'Your order has been placed. We will review it and send you a price and deadline.');
    }

    /** One of my orders with all details and its payments. */
    public function show(Request $request, Order $order): View
    {
        $this->checkOwner($request, $order);

        return view('customer.orders.show', [
            'order' => $order,
            'payments' => $order->payments()->orderBy('id')->get(),
        ]);
    }

    /** Accept the offer: Offered -> Accepted. */
    public function accept(Request $request, Order $order): RedirectResponse
    {
        $this->checkOwner($request, $order);

        if ($order->status != Order::OFFERED) {
            return $this->notAnOffer($order);
        }

        $order->status = Order::ACCEPTED;
        $order->save();

        return back()->with('success', 'Offer accepted. The next step is the 30% advance payment.');
    }

    /** Decline the offer: Offered -> Cancelled. */
    public function decline(Request $request, Order $order): RedirectResponse
    {
        $this->checkOwner($request, $order);

        if ($order->status != Order::OFFERED) {
            return $this->notAnOffer($order);
        }

        $order->status = Order::CANCELLED;
        $order->save();

        return back()->with('success', 'You declined the offer. The order is cancelled.');
    }

    // ---------------------------------------------------------------------
    // Helper methods (used only inside this controller)
    // ---------------------------------------------------------------------

    /** Someone else's order: show "404 Not Found", so we do not even admit it exists. */
    private function checkOwner(Request $request, Order $order): void
    {
        if ($order->customer_id != $request->user()->id) {
            abort(404);
        }
    }

    /** State Machine rule: only an Offered order can be accepted or declined. */
    private function notAnOffer(Order $order): RedirectResponse
    {
        return back()->with('error', 'This order is '.$order->status.'. Only an order with an offer can be answered.');
    }
}
