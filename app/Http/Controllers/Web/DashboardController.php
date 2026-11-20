<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

/**
 * The first page each role sees after login.
 * The routes already make sure only the right role reaches each method (role middleware).
 *
 *   customer()  GET /customer   customer dashboard
 *   admin()     GET /admin      admin dashboard
 *   team()      GET /team       team member's page (My Tasks)
 */
class DashboardController extends Controller
{
    public function customer(): View
    {
        return view('customer.dashboard');
    }

    public function admin(): View
    {
        return view('admin.dashboard');
    }

    public function team(): View
    {
        return view('team.dashboard');
    }
}
