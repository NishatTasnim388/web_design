<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ApproveOrderRequest;
use App\Http\Requests\Admin\RejectOrderRequest;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/**
 * Orders from the ADMIN's side (Blade pages): see all orders and review new ones (requirement 6.3).
 * Only routes with auth + role:admin reach this controller.
 *
 *   index()    GET  /admin/orders?status=Pending   all orders (optional status filter)
 *   show()     GET  /admin/orders/{id}             one order + the review forms
 *   approve()  POST /admin/orders/{id}/approve     send price + deadline (Pending -> Offered)
 *   reject()   POST /admin/orders/{id}/reject      reject with a reason (Pending -> Rejected)
 *   destroy()  DELETE /admin/orders/{id}           delete a Rejected or Cancelled order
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

    /**
     * Delete a closed order (Rejected or Cancelled) that has no paid payment and no project.
     * Orders with money or work in them are never deleted: they are business records.
     */
    public function destroy(Order $order): RedirectResponse
    {
        // 1. Only Rejected / Cancelled orders.
        if (! $order->canBeDeleted()) {
            return back()->with('error', 'Order #'.$order->id.' is '.$order->status.'. Only Rejected or Cancelled orders can be deleted.');
        }

        // 2. Extra safety: never delete an order that has a paid payment or a project.
        $hasPaidPayment = $order->payments()->where('status', Payment::PAID)->exists();
        if ($hasPaidPayment || $order->project()->exists()) {
            return back()->with('error', 'Order #'.$order->id.' has a payment or a project, so it is kept as a record.');
        }

        // 3. Delete the unpaid payment attempts and the order together (both or neither).
        $orderId = $order->id;
        DB::beginTransaction();
        try {
            $order->payments()->delete();
            $order->revisionRequests()->delete();
            $order->delete();   // the AI conversation (if any) keeps its text; its order_id becomes NULL
            DB::commit();       // the attachment rows go with the order (cascade)
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        // 4. Remove the order's attached files from the disk too.
        Storage::disk('local')->deleteDirectory('order-attachments/'.$orderId);

        return redirect()->route('admin.orders.index')->with('success', 'Order #'.$orderId.' was deleted.');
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
