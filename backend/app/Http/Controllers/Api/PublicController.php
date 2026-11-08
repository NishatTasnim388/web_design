<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PortfolioItem;
use App\Models\Service;
use Illuminate\Http\JsonResponse;

/**
 * Data for the public website. No login is needed for these routes.
 */
class PublicController extends Controller
{
    /** GET /api/services — active services, for the Home and Services pages. */
    public function services(): JsonResponse
    {
        $services = Service::where('is_active', true)
            ->orderBy('id')
            ->get(['id', 'name', 'description']);

        return response()->json(['data' => $services]);
    }

    /**
     * GET /api/portfolio — finished projects the customer allowed us to show.
     * Optional ?limit=3 is used by the Home page ("Recent work").
     */
    public function portfolio(): JsonResponse
    {
        $limit = min((int) request('limit', 50), 50);

        $items = PortfolioItem::with('order.service:id,name')
            // Business rule: only approved projects with the customer's permission.
            ->whereHas('order', fn ($q) => $q
                ->where('status', 'Completed')
                ->where('portfolio_permission', true))
            ->latest('published_at')
            ->limit($limit)
            ->get()
            ->map(fn (PortfolioItem $item) => [
                'id' => $item->id,
                'title' => $item->title,
                'description' => $item->description,
                'service' => $item->order->service->name,
                'image_url' => asset($item->image), // full URL the browser can load
                'live_link' => $item->live_link,
                'published_at' => $item->published_at->toDateString(),
            ]);

        return response()->json(['data' => $items]);
    }
}
