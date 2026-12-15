<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\PortfolioItem;
use App\Models\Review;
use App\Models\Service;
use Illuminate\View\View;

/**
 * The public website. No login is needed for these pages.
 * Each method gets data from the database and gives it to a Blade page (view).
 *
 *   home()       GET /            Home page
 *   services()   GET /services    all services
 *   portfolio()  GET /portfolio   all finished projects
 *   contact()    GET /contact     company details
 */
class PageController extends Controller
{
    public function home(): View
    {
        $services = $this->activeServices();
        $featured = $this->liveWebsites();     // our live shop websites, featured in "Recent work"
        $portfolio = $this->portfolioItems(3); // customer projects, shown when there is no live website
        $reviews = $this->publicReviews();     // reviews the customers allowed on the website

        // The 4 steps in "How it works": [title, text]
        $steps = [
            ['Place an order', 'Tell us what website you need.'],
            ['Get an offer', 'We send you a price and a deadline.'],
            ['Pay 30% advance', 'Our team starts working on your website.'],
            ['Review and receive', 'Approve the preview, pay the rest and get your website.'],
        ];

        // view('pages.home', [...]) opens resources/views/pages/home.blade.php
        // and gives it these variables: $services, $featured, $portfolio, $steps.
        return view('pages.home', [
            'services' => $services,
            'featured' => $featured,
            'portfolio' => $portfolio,
            'steps' => $steps,
            'reviews' => $reviews,
        ]);
    }

    public function services(): View
    {
        return view('pages.services', [
            'services' => $this->activeServices(),
        ]);
    }

    public function portfolio(): View
    {
        return view('pages.portfolio', [
            'featured' => $this->liveWebsites(),
            'portfolio' => $this->portfolioItems(50),
        ]);
    }

    public function contact(): View
    {
        // The details come from config/company.php, so the page needs no data from here.
        return view('pages.contact');
    }

    // ---------------------------------------------------------------------
    // Helper methods (used only inside this controller)
    // ---------------------------------------------------------------------

    /** Services the admin has not hidden, oldest first. */
    private function activeServices()
    {
        return Service::where('is_active', true)
            ->orderBy('id')
            ->get();
    }

    /** Active services that have a live demo website (the four online shops). */
    private function liveWebsites()
    {
        return Service::where('is_active', true)
            ->whereNotNull('demo_url')
            ->orderBy('id')
            ->get();
    }

    /** The 3 newest reviews that the customer allowed on the website. */
    private function publicReviews()
    {
        return Review::with(['author', 'order.service'])->where('is_public', true)->orderBy('id', 'desc')->limit(3)->get();
    }

    /**
     * Finished projects, newest first.
     * Business rule 8.3: only Completed orders whose customer gave permission.
     */
    private function portfolioItems(int $limit)
    {
        return PortfolioItem::with('order.service')
            ->whereHas('order', function ($query) {
                $query->where('status', 'Completed');
                $query->where('portfolio_permission', true);
            })
            ->orderBy('published_at', 'desc')
            ->limit($limit)
            ->get();
    }
}