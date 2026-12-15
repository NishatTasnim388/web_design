<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Company details saved by the admin (table "settings") replace the sample values of config/company.php,
 * on every request. So every page that shows config('company.phone') shows the new value.
 */
class LoadCompanySettings
{
    public function handle(Request $request, Closure $next): Response
    {
        try {
            foreach (Setting::pluck('value', 'key') as $key => $value) {
                if (array_key_exists($key, Setting::FIELDS) && $value !== null && $value !== '') {
                    config(['company.'.$key => $value]);
                }
            }
        } catch (\Throwable $e) {
            // The table does not exist yet (before "php artisan migrate"): keep the config values.
        }

        return $next($request);
    }
}
