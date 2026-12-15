<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\View\View;

/**
 * Reports for the ADMIN: money received, orders per month, orders by status, the best services.
 * The numbers are counted here in simple loops; the chart in the view is made with plain HTML bars (no chart library).
 *
 *   index()  GET /admin/reports
 */
class ReportController extends Controller
{
    public function index(): View
    {
        // The last 6 months, oldest first: ["2026-07" => ["label" => "Jul 2026", "income" => 0, "orders" => 0], ...]
        $months = [];
        for ($i = 5; $i >= 0; $i--) {
            $date = now()->startOfMonth()->subMonths($i);
            $months[$date->format('Y-m')] = ['label' => $date->format('M Y'), 'income' => 0, 'orders' => 0];
        }

        // Money received: only payments with status Paid, counted in the month they were paid
        $paidPayments = Payment::where('status', Payment::PAID)->get();
        foreach ($paidPayments as $payment) {
            $key = $payment->paid_at->format('Y-m');
            if (isset($months[$key])) {
                $months[$key]['income'] += $payment->amount;
            }
        }

        // Orders placed per month
        foreach (Order::all() as $order) {
            $key = $order->created_at->format('Y-m');
            if (isset($months[$key])) {
                $months[$key]['orders']++;
            }
        }

        // The longest bar is 100%; the others are in proportion (at least 1 to avoid dividing by zero)
        $maxIncome = max(1, collect($months)->max('income'));
        $maxOrders = max(1, collect($months)->max('orders'));

        // Still to be paid: price minus paid money, for orders that are running (accepted but not fully paid)
        $outstanding = 0;
        $running = Order::whereIn('status', [Order::ACCEPTED, Order::ADVANCE_PAID, Order::PREVIEW_SENT, Order::PREVIEW_APPROVED])->get();
        foreach ($running as $order) {
            $paid = $order->payments()->where('status', Payment::PAID)->sum('amount');
            $outstanding += max($order->price - $paid, 0);
        }

        // Orders by status (only the statuses that have orders)
        $byStatus = [];
        foreach (Order::STATUSES as $status) {
            $count = Order::where('status', $status)->count();
            if ($count > 0) {
                $byStatus[$status] = $count;
            }
        }

        // The services customers order most (top 5)
        $topServices = Order::with('service')->get()->groupBy('service_id')->map(function ($orders) {
            return ['name' => $orders->first()->service->name, 'orders' => $orders->count()];
        })->sortByDesc('orders')->take(5);

        return view('admin.reports', [
            'months' => $months,
            'maxIncome' => $maxIncome,
            'maxOrders' => $maxOrders,
            'totalIncome' => $paidPayments->sum('amount'),
            'thisMonthIncome' => $months[now()->format('Y-m')]['income'],
            'outstanding' => $outstanding,
            'orderCount' => Order::count(),
            'completedCount' => Order::where('status', Order::COMPLETED)->count(),
            'byStatus' => $byStatus,
            'topServices' => $topServices,
        ]);
    }
}
