<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * A deactivated account (status "inactive") is logged out at once, on every logged-in page,
 * even if the person was already logged in when the admin deactivated the account
 * (plan Day 26; fixed for file downloads in Day 47 review, note A1).
 *
 * Used on the whole "auth" route group, so no logged-in page can be forgotten.
 */
class EnsureActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->isActive()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')
                ->withErrors(['email' => 'This account has been deactivated. Please contact the admin.']);
        }

        return $next($request);
    }
}
