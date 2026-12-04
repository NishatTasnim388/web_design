<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Role-based access control.
 *
 * Used on routes like:  ->middleware('role:admin')  or  ->middleware('role:admin,team_member')
 * If the logged-in user's role is not in the list, the user is sent to his or her own start page
 * (for example a customer who opens /admin goes to /customer).
 *
 * A deactivated account (status "inactive") is logged out at once, even if it was logged in
 * before the admin deactivated it (plan Day 26: "blocked login for deactivated accounts").
 */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        // 1. Deactivated while logged in: log out and say why.
        if ($user && ! $user->isActive()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')
                ->withErrors(['email' => 'This account has been deactivated. Please contact the admin.']);
        }

        // 2. Wrong role (or not logged in).
        if (! $user || ! in_array($user->role, $roles, true)) {
            if ($user) {
                return redirect($user->homePath());
            }

            return redirect()->route('login');
        }

        return $next($request);
    }
}
