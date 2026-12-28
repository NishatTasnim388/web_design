<?php

namespace App\Http\Controllers\Web\Customer;

use App\Models\Alert;
use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\StoreOrderRequest;
use App\Models\AiConversation;
use App\Models\Order;
use App\Services\OrderService;
use App\Support\Search;
use App\Models\Service;
use App\Models\User;
use App\Models\WorkUpdate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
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
        $query = Order::with('service')
            ->where('customer_id', $request->user()->id)
            ->orderBy('id', 'desc');

        // Search: order number or service name
        $q = Search::clean($request->query('q'));
        if ($q != '') {
            $like = Search::like($q);
            $query->where(function ($w) use ($q, $like) {
                $w->where('id', ltrim($q, '#'))->orWhereHas('service', function ($s) use ($like) {
                    $s->where('name', 'like', $like);
                });
            });
        }

        // Filter by status (only the known names)
        $status = $request->query('status');
        if ($status && in_array($status, Order::STATUSES)) {
            $query->where('status', $status);
        } else {
            $status = null;
        }
        $orders = $query->get();

        // After the payment page, the customer comes back here with
        // ?payment=success|failed|cancelled|checking&order=5  (see PaymentCallbackController).
        $messages = [
            'success' => 'Payment successful. Thank you! Our team will start working on your website.',
            'failed' => 'The payment did not go through. No money was taken; you can try again.',
            'cancelled' => 'You cancelled the payment. You can pay whenever you are ready.',
            'checking' => 'We could not confirm your payment yet because bKash is not answering. Please do not pay again; contact us if the order does not move on soon.',
        ];
        $payment = $request->query('payment');
        $paymentMessage = null;
        if (is_string($payment) && isset($messages[$payment])) {
            $paymentMessage = $messages[$payment];
        }

        return view('customer.orders.index', [
            'orders' => $orders,
            'payment' => $payment,
            'paymentMessage' => $paymentMessage,
            'paymentOrderId' => $request->query('order'),
            'q' => $q,
            'status' => $status,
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
    public function store(StoreOrderRequest $request, OrderService $orders): RedirectResponse
    {
        $customer = $request->user();
        $data = $request->validated();

        // A double click sends the form twice. The lock makes the second one wait (at most 15 seconds),
        // and then it finds the order of the first one.
        $lock = Cache::lock('place-order-'.$customer->id, 30);
        $lock->block(15);
        try {
            $sameOrder = $this->sameOrderJustNow($customer, $data);
            $order = $sameOrder ?? $orders->place($customer, $data, $request->file('attachments', []));
        } finally {
            $lock->release();
        }

        if (! $sameOrder) {
            $this->linkAiChat($request, $order);
        }

        return redirect()
            ->route('customer.orders.show', $order)
            ->with('success', 'Your order has been placed. We will review it and send you a price and deadline.');
    }

    /** One of my orders with all details and its payments. */
    public function show(Request $request, Order $order): View
    {
        $this->checkOwner($request, $order);

        $tasks = collect(); // both stay empty until the project starts
        $workUpdates = collect();
        if ($order->project) {
            // The work on the website (only the task titles and their status are shown to the customer)
            $tasks = $order->project->tasks()->orderBy('due_date')->orderBy('id')->get();

            // The work the admin showed for checking, newest first (only the files the admin chose)
            $workUpdates = WorkUpdate::whereIn('task_id', $tasks->pluck('id'))
                ->with(['task', 'files', 'comments.author', 'comments.files'])
                ->orderByDesc('id')
                ->get();
        }

        return view('customer.orders.show', [
            'order' => $order,
            'payments' => $order->payments()->orderBy('id')->get(),
            'tasks' => $tasks,
            'workUpdates' => $workUpdates,
            // The customer's bug reports and change requests with their screenshots, newest first
            'changeRequests' => $order->revisionRequests()->with(['attachments', 'tasks.assignee'])->orderBy('id', 'desc')->get(),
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

        Alert::sendToAdmins($request->user()->name.' accepted the offer of order #'.$order->id.'.', route('admin.orders.show', $order, false));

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

        Alert::sendToAdmins($request->user()->name.' declined the offer of order #'.$order->id.'.', route('admin.orders.show', $order, false));

        return back()->with('success', 'You declined the offer. The order is cancelled.');
    }

    // ---------------------------------------------------------------------
    // Helper methods (used only inside this controller)
    // ---------------------------------------------------------------------

    /** The same order placed in the last 20 seconds (a double click), or null. */
    private function sameOrderJustNow(User $customer, array $data): ?Order
    {
        return Order::where('customer_id', $customer->id)
            ->where('service_id', $data['service_id'])
            ->where('requirements', $data['requirements'] ?? '')
            ->where('status', Order::PENDING)
            ->where('created_at', '>=', now()->subSeconds(20))
            ->first();
    }

    /** If the form was filled by the AI assistant, save the chat with the order (the admin can read it). */
    private function linkAiChat(Request $request, Order $order): void
    {
        $chatId = $request->input('ai_conversation_id');
        if (! $chatId) {
            return;
        }

        $chat = AiConversation::where('id', $chatId)
            ->where('customer_id', $request->user()->id)
            ->whereNull('order_id')
            ->first();
        if ($chat) {
            $chat->order_id = $order->id;
            $chat->save();
        }
    }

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
