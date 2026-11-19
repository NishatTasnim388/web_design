<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php', // only the SSLCOMMERZ payment callbacks
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Short name "role" for our role middleware.
        $middleware->alias([
            'role' => \App\Http\Middleware\EnsureRole::class,
        ]);

        // "auth": a visitor who opens a protected page goes to a login page first.
        // Admin pages go to the Admin Login page, all other pages to the normal Login page.
        $middleware->redirectGuestsTo(function (Request $request) {
            if ($request->is('admin') || $request->is('admin/*')) {
                return route('admin.login');
            }

            return route('login');
        });

        // "guest": a logged-in user who opens /login or /register goes to his or her own start page.
        $middleware->redirectUsersTo(function (Request $request) {
            return $request->user()->homePath();
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Laravel's normal error pages are used (for example the "404 Not Found" page).
    })->create();
