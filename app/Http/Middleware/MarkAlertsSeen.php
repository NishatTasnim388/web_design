<?php

namespace App\Http\Middleware;

use App\Models\Alert;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * A notification counts as seen when the user opens the page it points to,
 * also without opening the notification list (for example from the order page or the email link).
 * So the number on the bell goes down by itself.
 */
class MarkAlertsSeen
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $request->isMethod('GET')) {
            $here = $this->pathOf($request->url());
            $seen = Alert::where('user_id', $user->id)->where('is_read', false)->get(['id', 'link'])
                ->filter(fn ($alert) => $this->pathOf($alert->link) == $here)
                ->pluck('id');

            if ($seen->isNotEmpty()) {
                Alert::whereIn('id', $seen)->update(['is_read' => true]);
            }
        }

        return $next($request);
    }

    /** "http://localhost/Nishat/customer/orders/5#work-updates" -> "nishat/customer/orders/5" (no host, query or #part) */
    private function pathOf(string $link): string
    {
        return strtolower(trim(parse_url(url($link), PHP_URL_PATH) ?? '', '/'));
    }
}
