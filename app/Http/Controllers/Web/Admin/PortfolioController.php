<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePortfolioItemRequest;
use App\Models\Order;
use App\Models\PortfolioItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * The ADMIN adds delivered projects to the public Portfolio page (plan Day 38, requirement 6.9).
 *
 *   index()  GET  /admin/portfolio                 projects ready to add + the ones already shown
 *   store()  POST /admin/orders/{id}/portfolio     add one project to the portfolio
 *
 * Business rule 8.3: only a Completed order whose customer gave permission (Order::canBeAddedToPortfolio).
 * The public page (PageController@portfolio) shows only these items.
 */
class PortfolioController extends Controller
{
    public function index(): View
    {
        // Completed orders with permission and no portfolio item yet
        $ready = Order::with(['customer', 'service'])
            ->where('status', Order::COMPLETED)
            ->where('portfolio_permission', true)
            ->whereDoesntHave('portfolioItem')
            ->orderBy('id', 'desc')
            ->get();

        $items = PortfolioItem::with('order.service')->orderBy('published_at', 'desc')->get();

        return view('admin.portfolio.index', [
            'ready' => $ready,
            'items' => $items,
        ]);
    }

    public function store(StorePortfolioItemRequest $request, Order $order): RedirectResponse
    {
        // The rule: delivered, the customer said yes, and not added before.
        if (! $order->canBeAddedToPortfolio()) {
            return back()->with('error', 'This project cannot be added: it must be delivered, and the customer must have given permission.');
        }

        // Save the picture in public/portfolio-uploads/ so the public page can show it with asset().
        $file = $request->file('image');
        $name = Str::random(20).'.'.$file->extension();
        $file->move(public_path('portfolio-uploads'), $name);

        $item = new PortfolioItem();
        $item->order_id = $order->id;
        $item->title = $request->title;
        $item->description = $request->description;
        $item->image = 'portfolio-uploads/'.$name;
        $item->live_link = $request->live_link;
        $item->published_at = now();
        $item->save();

        return redirect()->route('admin.portfolio.index')
            ->with('success', '"'.$item->title.'" is now on the public Portfolio page.');
    }
}
