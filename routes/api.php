<?php

use App\Http\Controllers\PaymentCallbackController;
use Illuminate\Support\Facades\Route;

/*
| Only the bKash payment callback lives here. Every URL starts with /api.
|
| Why not in routes/web.php with the other pages? bKash sends the browser here from another website,
| and the address must also work when the login has expired. Routes in this file keep no session.
| All website pages are in routes/web.php.
*/

// bKash adds ?paymentID=...&status=success|failure|cancel
Route::get('/payment/bkash/callback/{transactionId}', [PaymentCallbackController::class, 'bkash']);
