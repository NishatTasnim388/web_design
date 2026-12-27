<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Env;

// XAMPP runs many requests inside one Apache process, and putenv() values are shared by all of them.
// Without this line a request can lose its .env values and show a random 500 error.
Env::disablePutenv();

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php', // only the bKash payment callback
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // ngrok (or any tunnel on this computer) talks to Laravel from 127.0.0.1 and says
        // "the visitor used https" in the X-Forwarded-Proto header. Trusting only this computer
        // lets Laravel build https:// links behind ngrok, while nobody outside can fake the header.
        $middleware->trustProxies(at: ['127.0.0.1', '::1']);

        // Safe security headers on every response, also 404 pages (see SecurityHeaders).
        $middleware->append(\App\Http\Middleware\SecurityHeaders::class);
        // The company details the admin changed (phone, address, ...)
        $middleware->append(\App\Http\Middleware\LoadCompanySettings::class);
        // Opening the page a notification points to marks that notification as read (web pages only)
        $middleware->web(append: [\App\Http\Middleware\MarkAlertsSeen::class]);

        // Short name "role" for our role middleware.
        $middleware->alias([
            'role' => \App\Http\Middleware\EnsureRole::class,
            'active' => \App\Http\Middleware\EnsureActive::class,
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
