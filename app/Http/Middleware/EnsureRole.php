<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Role-based access control.
 *
 * Used on routes like:  ->middleware('role:admin')  or  ->middleware('role:admin,team_member')
 * If the logged-in user's role is not in the list, the user is sent to his or her own start page
 * (for example a customer who opens /admin goes to /customer).
 *
 * Deactivated accounts are handled earlier, by EnsureActive (the "active" middleware on the auth group).
 */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        // Wrong role (or not logged in).
        if (! $user || ! in_array($user->role, $roles, true)) {
            if ($user) {
                return redirect($user->homePath());
            }

            return redirect()->route('login');
        }

        return $next($request);
    }
}
