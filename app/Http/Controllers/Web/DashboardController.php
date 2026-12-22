<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Task;
use App\Support\NextSteps;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The first page each role sees after login.
 * The routes already make sure only the right role reaches each method (role middleware).
 *
 *   customer()  GET /customer   customer dashboard: my numbers + latest orders
 *   admin()     GET /admin      admin dashboard: company numbers + latest orders
 *   (The team member's page, GET /team, is Team\TaskController@index.)
 */
class DashboardController extends Controller
{
    /** Orders where the work is going on (after the advance, before delivery). */
    private const IN_PROGRESS = [
        Order::ADVANCE_PAID, Order::PREVIEW_SENT, Order::PREVIEW_APPROVED, Order::FULLY_PAID,
    ];

    public function customer(Request $request): View
    {
        $customerId = $request->user()->id;

        // The 4 numbers on the cards
        $stats = [
            'total' => Order::where('customer_id', $customerId)->count(),
            // Offered = answer the offer, Accepted = pay the 30%, Preview Sent = review the preview, Preview Approved = pay the 70%
            'action' => Order::where('customer_id', $customerId)
                ->whereIn('status', Order::CUSTOMER_ACTION_STATUSES)
                ->count(),
            'progress' => Order::where('customer_id', $customerId)->whereIn('status', self::IN_PROGRESS)->count(),
            'completed' => Order::where('customer_id', $customerId)->where('status', Order::COMPLETED)->count(),
        ];

        $latestOrders = Order::with('service')
            ->where('customer_id', $customerId)
            ->orderBy('id', 'desc')
            ->limit(4)
            ->get();

        // Orders still on the way (not Rejected, Cancelled or Completed), each with its stage tracker (plan Day 36)
        $activeOrders = Order::with(['service', 'payments', 'project.tasks'])
            ->where('customer_id', $customerId)
            ->whereNotIn('status', [Order::REJECTED, Order::CANCELLED, Order::COMPLETED])
            ->orderBy('id', 'desc')
            ->get();

        return view('customer.dashboard', [
            'nextSteps' => NextSteps::forCustomer($request->user()),
            'activeOrders' => $activeOrders,
            'stats' => $stats,
            'latestOrders' => $latestOrders,
        ]);
    }

    public function admin(): View
    {
        $stats = [
            'pending' => Order::where('status', Order::PENDING)->count(),
            'progress' => Order::whereIn('status', self::IN_PROGRESS)->count(),
            'completed' => Order::where('status', Order::COMPLETED)->count(),
            'received' => Payment::where('status', Payment::PAID)->sum('amount'), // money received (BDT)
        ];

        $latestOrders = Order::with(['customer', 'service'])
            ->orderBy('id', 'desc')
            ->limit(6)
            ->get();

        // Deadline warning: work that is late or due in the next 3 days
        $soon = now()->addDays(3)->toDateString();
        $dueOrders = Order::with(['customer', 'service'])
            ->whereIn('status', self::IN_PROGRESS)
            ->whereDate('deadline', '<=', $soon)
            ->orderBy('deadline')
            ->get();
        $dueTasks = Task::with(['assignee', 'project'])
            ->where('status', '!=', Task::APPROVED)
            ->whereDate('due_date', '<=', $soon)
            ->orderBy('due_date')
            ->get();

        return view('admin.dashboard', [
            'nextSteps' => NextSteps::forAdmin(),
            'dueOrders' => $dueOrders,
            'dueTasks' => $dueTasks,
            'stats' => $stats,
            'latestOrders' => $latestOrders,
        ]);
    }
}
