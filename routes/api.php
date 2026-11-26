<?php

use App\Http\Controllers\PaymentCallbackController;
use Illuminate\Support\Facades\Route;

/*
| Only the SSLCOMMERZ payment callbacks live here. Every URL starts with /api.
|
| Why not in routes/web.php with the other pages? Routes in this file keep no session
| and need no CSRF key. SSLCOMMERZ's POST comes from another website, so it has neither:
| a web route would refuse it (419) and could overwrite the customer's login cookie.
| All website pages are in routes/web.php.
*/

Route::prefix('payment/sslcommerz')->group(function () {
    Route::post('/success', [PaymentCallbackController::class, 'success']);
    Route::post('/fail', [PaymentCallbackController::class, 'fail']);
    Route::post('/cancel', [PaymentCallbackController::class, 'cancel']);
    // IPN: SSLCOMMERZ's server confirms a payment even if the customer closed the browser.
    Route::post('/ipn', [PaymentCallbackController::class, 'ipn']);
});
