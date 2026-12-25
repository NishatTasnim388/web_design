<?php

namespace App\Http\Controllers\Web\Admin;

use App\Models\Alert;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SendPreviewRequest;
use App\Models\Order;
use App\Models\Project;
use Illuminate\Http\RedirectResponse;

/**
 * The ADMIN sends the preview to the customer (plan Day 33, requirement 6.8).
 *
 *   send()  POST /admin/projects/{id}/send-preview
 *
 * Business rule: only when every task of the project is Approved (Project::canSendPreview).
 * The order then becomes "Preview Sent" and the customer can approve it or ask for revisions.
 * If this is the second preview (after a revision), the old revision requests are now Resolved.
 */
class PreviewController extends Controller
{
    /** Send the preview link: Advance Paid -> Preview Sent (only when every task is Approved). Resolves open revisions. */
    public function send(SendPreviewRequest $request, Project $project): RedirectResponse
    {
        if ($project->order->hasUnassignedRequests()) {
            return back()->with('error', 'The customer asked for a change that nobody works on yet. Give it to a team member or mark it as resolved first (Customer feedback page).');
        }

        if (! $project->canSendPreview()) {
            return back()->with('error', 'The preview can be sent only when every task is approved.');
        }

        $order = $project->order;
        $order->preview_link = $request->preview_link;
        $order->status = Order::PREVIEW_SENT;
        $order->save();

        // The customer's earlier revision comments have been worked on.
        $order->revisionRequests()->where('status', 'Open')->update(['status' => 'Resolved']);

        Alert::send($order->customer_id, 'The preview of order #'.$order->id.' is ready. Please check it.', route('customer.orders.show', $order, false));

        return back()->with('success', 'The preview was sent to '.$order->customer->name.'.');
    }
}
