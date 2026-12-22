<?php

namespace App\Http\Controllers\Web\Customer;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\WorkUpdate;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Two pages in the CUSTOMER's menu, so nothing has to be looked for inside the orders:
 *
 *   checks()    GET /customer/work       Work to check: everything we showed, from every order (waiting first)
 *   projects()  GET /customer/projects   My Projects: how far each running website is
 */
class WorkController extends Controller
{
    public function checks(Request $request): View
    {
        $request->user()->markSeen('work'); // the red number in the menu goes back to 0

        $updates = WorkUpdate::with(['task.project.order.service', 'files', 'comments.author', 'comments.files'])
            ->whereHas('task.project.order', function ($q) use ($request) {
                $q->where('customer_id', $request->user()->id);
            })
            ->orderByRaw("CASE WHEN status = 'Waiting' THEN 0 ELSE 1 END")
            ->orderByDesc('id')
            ->get();

        return view('customer.work.index', ['updates' => $updates]);
    }

    public function projects(Request $request): View
    {
        $orders = Order::with(['service', 'project.tasks'])
            ->where('customer_id', $request->user()->id)
            ->whereHas('project')
            ->orderByDesc('id')
            ->get();

        return view('customer.work.projects', [
            'running' => $orders->whereIn('status', Order::PROJECT_STATUSES),
            'delivered' => $orders->where('status', Order::COMPLETED),
            // How many shown pieces of work wait for the customer's answer, per order
            'waiting' => WorkUpdate::where('status', WorkUpdate::WAITING)
                ->whereHas('task.project.order', function ($q) use ($request) {
                    $q->where('customer_id', $request->user()->id);
                })
                ->with('task.project')
                ->get()
                ->countBy(fn ($u) => $u->task->project->order_id),
        ]);
    }
}
