<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Adds three safe headers to every page (Day 45):
 *  - X-Frame-Options: no other website can show our pages inside a frame (stops clickjacking).
 *  - X-Content-Type-Options: the browser must trust the file type we send (stops "sniffing").
 *  - Referrer-Policy: other websites only learn our domain, not the full page address.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');

        return $response;
    }
}
