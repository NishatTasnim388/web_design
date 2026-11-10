<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PortfolioItem;
use App\Models\Service;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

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
    public function portfolio(Request $request): JsonResponse
    {
        // How many items to send: what the page asked for, but never more than 50.
        $limit = (int) $request->input('limit', 50);
        if ($limit < 1 || $limit > 50) {
            $limit = 50;
        }

        // Business rule 8.3: only Completed orders where the customer gave permission.
        $items = PortfolioItem::whereHas('order', function ($query) {
            $query->where('status', 'Completed');
            $query->where('portfolio_permission', true);
        })
            ->orderBy('published_at', 'desc')
            ->limit($limit)
            ->get();

        $result = [];
        foreach ($items as $item) {
            $result[] = [
                'id' => $item->id,
                'title' => $item->title,
                'description' => $item->description,
                'service' => $item->order->service->name,
                'image_url' => asset($item->image), // full URL the browser can load
                'live_link' => $item->live_link,
                'published_at' => $item->published_at->toDateString(),
            ];
        }

        return response()->json(['data' => $result]);
    }
}
