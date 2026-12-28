<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\PortfolioItem;
use App\Models\Review;
use App\Models\Service;
use App\Models\User;
use Illuminate\View\View;

/**
 * The public website. No login is needed for these pages.
 * Each method gets data from the database and gives it to a Blade page (view).
 *
 *   home()       GET /            Home page
 *   services()   GET /services    all services
 *   portfolio()  GET /portfolio   all finished projects
 *   about()      GET /about       who we are, our team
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

        // The 4 steps in "How it works": [title, text, icon]
        $steps = [
            ['Place an order', 'Tell us what website you need.', 'clipboard'],
            ['Get an offer', 'We send you a price and a deadline.', 'mail'],
            ['Pay 30% advance', 'Our team starts working on your website.', 'banknotes'],
            ['Review and receive', 'Approve the preview, pay the rest and get your website.', 'trophy'],
        ];

        // The numbers under the hero, all counted from the database: [number, label]
        $facts = $this->facts();

        // view('pages.home', [...]) opens resources/views/pages/home.blade.php
        // and gives it these variables: $services, $featured, $portfolio, $steps.
        return view('pages.home', [
            'services' => $services,
            'featured' => $featured,
            'portfolio' => $portfolio,
            'steps' => $steps,
            'reviews' => $reviews,
            // The average stars and the number of all reviews, e.g. [4.8, 9]
            'rating' => [round((float) Review::avg('rating'), 1), Review::count()],
            'facts' => $facts,
        ]);
    }

    public function services(): View
    {
        $services = $this->activeServices();

        // The services under their group, in the order of Service::GROUPS. A group without a service is left out.
        $groups = [];
        foreach (Service::GROUPS as $group) {
            foreach ($services as $service) {
                if ($service->group() == $group) {
                    $groups[$group][] = $service;
                }
            }
        }

        return view('pages.services', [
            'services' => $services,
            'groups' => $groups,
        ]);
    }

    public function portfolio(): View
    {
        return view('pages.portfolio', [
            'featured' => $this->liveWebsites(),
            'portfolio' => $this->portfolioItems(50),
        ]);
    }

    /** About us: who we are, our numbers and our team (the team members and the admin from the users table). */
    public function about(): View
    {
        $team = User::whereIn('role', [User::ROLE_ADMIN, User::ROLE_TEAM_MEMBER])
            ->where('status', 'active')
            ->orderByRaw("role = ? desc", [User::ROLE_ADMIN]) // the admin (project lead) first
            ->orderBy('id')
            ->get();

        return view('pages.about', [
            'team' => $team,
            'facts' => $this->facts(),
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

    /** The numbers under the home hero and on the About page, all counted from the database: [number, label] */
    private function facts(): array
    {
        return [
            [$this->liveWebsites()->count(), 'live websites we built'],
            [Order::where('status', Order::COMPLETED)->count(), 'projects delivered to customers'],
            [$this->activeServices()->count(), 'kinds of websites'],
            [Order::ADVANCE_PERCENT.'%', 'advance to start the work'],
        ];
    }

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