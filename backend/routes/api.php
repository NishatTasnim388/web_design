<?php

use App\Http\Controllers\Api\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\Customer\OrderController as CustomerOrderController;
use App\Http\Controllers\Api\Customer\PaymentController as CustomerPaymentController;
use App\Http\Controllers\Api\PaymentCallbackController;
use App\Http\Controllers\Api\PublicController;
use Illuminate\Support\Facades\Route;

/*
| API routes. Every URL here starts with /api, for example POST /api/login.
*/

// Public website data: anyone can read it.
Route::get('/services', [PublicController::class, 'services']);
Route::get('/portfolio', [PublicController::class, 'portfolio']);

// SSLCOMMERZ sends the customer's browser back here after paying (no login token on these requests).
Route::prefix('payment/sslcommerz')->group(function () {
    Route::post('/success', [PaymentCallbackController::class, 'success']);
    Route::post('/fail', [PaymentCallbackController::class, 'fail']);
    Route::post('/cancel', [PaymentCallbackController::class, 'cancel']);
});

// Public: no login needed. "throttle" allows at most 10 tries per minute (stops password guessing).
Route::middleware('throttle:10,1')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/admin/login', [AuthController::class, 'adminLogin']); // Admin Login page: admin only
});

// Logged in: a valid Sanctum token is required.
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    // Customer area: every URL starts with /api/customer and needs role "customer".
    Route::middleware('role:customer')->prefix('customer')->group(function () {
        Route::get('/orders', [CustomerOrderController::class, 'index']);
        Route::post('/orders', [CustomerOrderController::class, 'store']);
        Route::get('/orders/{order}', [CustomerOrderController::class, 'show']);
        Route::post('/orders/{order}/accept', [CustomerOrderController::class, 'accept']);
        Route::post('/orders/{order}/decline', [CustomerOrderController::class, 'decline']);
        Route::post('/orders/{order}/pay-advance', [CustomerPaymentController::class, 'advance']);
    });

    // Admin area: every URL starts with /api/admin and needs role "admin".
    Route::middleware('role:admin')->prefix('admin')->group(function () {
        Route::get('/orders', [AdminOrderController::class, 'index']);
        Route::get('/orders/{order}', [AdminOrderController::class, 'show']);
        Route::post('/orders/{order}/approve', [AdminOrderController::class, 'approve']);
        Route::post('/orders/{order}/reject', [AdminOrderController::class, 'reject']);
    });

    // Role checks. Real admin, customer and team routes are added in later features;
    // these small test routes show that the role middleware works.
    Route::get('/admin/ping', fn () => ['message' => 'Hello admin'])->middleware('role:admin');
    Route::get('/customer/ping', fn () => ['message' => 'Hello customer'])->middleware('role:customer');
    Route::get('/team/ping', fn () => ['message' => 'Hello team member'])->middleware('role:team_member');
});
