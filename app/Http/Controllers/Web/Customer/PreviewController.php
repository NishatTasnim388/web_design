<?php

namespace App\Http\Controllers\Web\Customer;

use App\Models\Alert;
use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\RequestRevisionRequest;
use App\Models\Order;
use App\Models\RevisionRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The CUSTOMER looks at the preview and decides (plan Day 33, requirement 6.8).
 * Only routes with auth + role:customer reach this controller. Someone else's order gives 404.
 *
 *   show()             GET  /customer/orders/{id}/preview          the preview link + Approve / Request revisions
 *   approve()          POST /customer/orders/{id}/approve-preview  order -> Preview Approved (then the 70% is paid)
 *   requestRevision()  POST /customer/orders/{id}/request-revision comments saved, order goes back to development
 */
class PreviewController extends Controller
{
    /** The preview page. Only while the order is "Preview Sent"; otherwise back to the order with a message. */
    public function show(Request $request, Order $order): View|RedirectResponse
    {
        $this->checkOwner($request, $order);

        if ($order->status != Order::PREVIEW_SENT) {
            return redirect()->route('customer.orders.show', $order)
                ->with('error', 'There is no preview waiting for your answer.');
        }

        return view('customer.orders.preview', [
            'order' => $order,
            'revisions' => $order->revisionRequests()->orderBy('id', 'desc')->get(),
        ]);
    }

    /** Approve the preview: Preview Sent -> Preview Approved. Also saves the portfolio permission (checkbox). */
    public function approve(Request $request, Order $order): RedirectResponse
    {
        $this->checkOwner($request, $order);

        if ($order->status != Order::PREVIEW_SENT) {
            return back()->with('error', 'This order is '.$order->status.', so the preview cannot be approved now.');
        }

        // The admin opened a task again after sending the preview: the customer must see the finished work first.
        if ($order->hasUnfinishedTasks()) {
            return back()->with('error', 'Our team is still working on this website. You can approve the preview when the work is finished; we will tell you.');
        }

        $order->status = Order::PREVIEW_APPROVED;
        // The checkbox: may we show this project in our portfolio? (unchecked = no)
        $order->portfolio_permission = $request->boolean('portfolio_permission');
        $order->save();

        Alert::sendToAdmins($request->user()->name.' approved the preview of order #'.$order->id.'.', route('admin.orders.show', $order, false));

        return redirect()->route('customer.orders.show', $order)
            ->with('success', 'Thank you! The preview is approved. Please pay the remaining 70% now.');
    }

    /** Ask for changes: saves an Open revision request and sends the order back, Preview Sent -> Advance Paid. */
    public function requestRevision(RequestRevisionRequest $request, Order $order): RedirectResponse
    {
        $this->checkOwner($request, $order);

        if ($order->status != Order::PREVIEW_SENT) {
            return back()->with('error', 'This order is '.$order->status.', so changes cannot be requested now.');
        }

        $revision = new RevisionRequest();
        $revision->order_id = $order->id;
        $revision->comments = $request->comments;
        $revision->status = 'Open';
        $revision->save();

        // The work goes back to development; the admin makes correction tasks from the comments.
        $order->status = Order::ADVANCE_PAID;
        $order->save();

        Alert::sendToAdmins($request->user()->name.' asked for changes on order #'.$order->id.'.', route('admin.revisions.index', [], false));

        return redirect()->route('customer.orders.show', $order)
            ->with('success', 'We received your comments. Our team will work on the changes and send a new preview.');
    }

    // ---------------------------------------------------------------------
    // Helper methods (used only inside this controller)
    // ---------------------------------------------------------------------

    /** Someone else's order: 404, so we do not even admit it exists. */
    private function checkOwner(Request $request, Order $order): void
    {
        if ($order->customer_id != $request->user()->id) {
            abort(404);
        }
    }
}
