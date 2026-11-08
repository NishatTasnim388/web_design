<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Role-based access control.
 *
 * Used on routes like:  ->middleware('role:admin')  or  ->middleware('role:admin,team_member')
 * If the logged-in user's role is not in the list, the request is stopped with 403 Forbidden.
 */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user || ! in_array($user->role, $roles, true)) {
            return response()->json(['message' => 'You are not allowed to do this.'], 403);
        }

        return $next($request);
    }
}
