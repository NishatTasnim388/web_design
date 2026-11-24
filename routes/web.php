<?php

use App\Http\Controllers\Web\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\Customer\OrderController as CustomerOrderController;
use App\Http\Controllers\Web\Customer\PaymentController as CustomerPaymentController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\PageController;
use Illuminate\Support\Facades\Route;

/*
| Website pages (Blade). Each route opens one page.
| ->name('home') gives the route a name, so a page can link to it with route('home').
*/

// 1. Public website: anyone can open these
Route::get('/', [PageController::class, 'home'])->name('home');
Route::get('/services', [PageController::class, 'services'])->name('services');
Route::get('/portfolio', [PageController::class, 'portfolio'])->name('portfolio');
Route::get('/contact', [PageController::class, 'contact'])->name('contact');

// 2. Login and Register: only for visitors who are NOT logged in ("guest").
//    A logged-in user who opens /login is sent to his or her own start page.
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::get('/admin/login', [AuthController::class, 'showAdminLogin'])->name('admin.login');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');

    // "throttle:10,1" = at most 10 tries per minute (stops password guessing)
    Route::middleware('throttle:10,1')->group(function () {
        Route::post('/login', [AuthController::class, 'login']);
        Route::post('/admin/login', [AuthController::class, 'adminLogin']);
        Route::post('/register', [AuthController::class, 'register']);
    });
});

// 3. Logged in ("auth"): a visitor is sent to the Login page first.
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Customer area: only role "customer"
    Route::middleware('role:customer')->group(function () {
        Route::get('/customer', [DashboardController::class, 'customer'])->name('customer.dashboard');

        // "new" must come before "{order}", otherwise Laravel would look for an order with id "new".
        Route::get('/customer/orders', [CustomerOrderController::class, 'index'])->name('customer.orders.index');
        Route::get('/customer/orders/new', [CustomerOrderController::class, 'create'])->name('customer.orders.create');
        Route::post('/customer/orders', [CustomerOrderController::class, 'store'])->name('customer.orders.store');
        Route::get('/customer/orders/{order}', [CustomerOrderController::class, 'show'])->name('customer.orders.show');
        Route::post('/customer/orders/{order}/accept', [CustomerOrderController::class, 'accept'])->name('customer.orders.accept');
        Route::post('/customer/orders/{order}/decline', [CustomerOrderController::class, 'decline'])->name('customer.orders.decline');
        Route::post('/customer/orders/{order}/pay-advance', [CustomerPaymentController::class, 'advance'])->name('customer.orders.pay-advance');
        Route::post('/customer/orders/{order}/pay-bkash', [CustomerPaymentController::class, 'advanceBkash'])->name('customer.orders.pay-bkash');
        // bKash sends the customer back here (GET), so the login cookie comes along.
        Route::get('/customer/payments/{payment}/bkash-callback', [CustomerPaymentController::class, 'bkashCallback'])->name('customer.payments.bkash-callback');
    });

    // Admin area: only role "admin"
    Route::middleware('role:admin')->group(function () {
        Route::get('/admin', [DashboardController::class, 'admin'])->name('admin.dashboard');

        Route::get('/admin/orders', [AdminOrderController::class, 'index'])->name('admin.orders.index');
        Route::get('/admin/orders/{order}', [AdminOrderController::class, 'show'])->name('admin.orders.show');
        Route::post('/admin/orders/{order}/approve', [AdminOrderController::class, 'approve'])->name('admin.orders.approve');
        Route::post('/admin/orders/{order}/reject', [AdminOrderController::class, 'reject'])->name('admin.orders.reject');
        // DELETE: an HTML form can only send POST, so the form adds @method('DELETE').
        Route::delete('/admin/orders/{order}', [AdminOrderController::class, 'destroy'])->name('admin.orders.destroy');
    });

    // Team member area: only role "team_member"
    Route::middleware('role:team_member')->group(function () {
        Route::get('/team', [DashboardController::class, 'team'])->name('team.dashboard');
    });
});
