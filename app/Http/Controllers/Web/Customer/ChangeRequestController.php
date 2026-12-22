<?php

namespace App\Http\Controllers\Web\Customer;

use App\Models\Alert;
use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\StoreChangeRequestRequest;
use App\Models\Order;
use App\Models\RevisionRequest;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;

/**
 * The CUSTOMER reports a bug or asks for a design / content change on a project, with screenshots.
 * (Different from "Request changes" on the preview page: this one does not change the order status,
 * so it also works after delivery.)
 *
 *   store()  POST /customer/orders/{id}/changes
 *
 * The admin sees it on the Revisions page and gives it to a team member; the team member sees it on the task page.
 */
class ChangeRequestController extends Controller
{
    public function store(StoreChangeRequestRequest $request, Order $order, OrderService $orders): RedirectResponse
    {
        // 1. Someone else's order: 404, so we do not even admit it exists
        if ($order->customer_id != $request->user()->id) {
            abort(404);
        }

        // 2. The project must have started (after the advance payment)
        if (! in_array($order->status, Order::CHANGE_REQUEST_STATUSES)) {
            return back()->with('error', 'You can report a problem or ask for a change after the work has started. This order is '.$order->status.'.');
        }

        // 3. Save the request and its screenshots
        $revision = new RevisionRequest();
        $revision->order_id = $order->id;
        $revision->type = $request->type;
        $revision->comments = $request->comments;
        $revision->page_url = $request->page_url;
        $revision->status = 'Open';
        $revision->save();

        $orders->attachFiles($order, $request->user(), $request->file('screenshots', []), $revision->id);

        Alert::sendToAdmins($request->user()->name.' sent a change request for order #'.$order->id.'.', route('admin.revisions.index', [], false));

        return redirect()->route('customer.orders.show', $order)
            ->with('success', 'We received your request. The admin will give it to a team member. You can follow its status below.');
    }
}
