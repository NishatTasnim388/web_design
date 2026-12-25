<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Talks to the bKash Tokenized Checkout API, version 2 (Adapter pattern: the rest of the app
 * does not need to know bKash's field names or URLs). Docs: https://developer.bka.sh
 *
 *  1. createPayment()   -> asks bKash for a payment page for this payment.
 *  2. executePayment()  -> after the customer approved it there, takes the money and returns bKash's answer.
 *  3. queryPayment()    -> asks "what happened to this payment?" when execute gave no clear answer.
 *
 * We never trust "status=success" in the browser, because anyone can type that address.
 * bKash takes the money only when OUR server calls execute, so a payment the customer
 * approved but we did not execute costs the customer nothing.
 */
class BkashService
{
    private const TOKEN_KEY = 'bkash.id_token';

    /** True when all bKash keys are filled in .env. */
    public function isConfigured(): bool
    {
        return filled(config('services.bkash.base_url'))
            && filled(config('services.bkash.username'))
            && filled(config('services.bkash.password'))
            && filled(config('services.bkash.app_key'))
            && filled(config('services.bkash.app_secret'));
    }

    /**
     * Step 1: create a bKash payment. Returns ['paymentId' => ..., 'url' => the bKash page].
     *
     * @throws RuntimeException when bKash refuses the request or cannot be reached
     */
    public function createPayment(Payment $payment): array
    {
        $answer = $this->send('/tokenized-checkout/payment/create', [
            'payerReference' => 'order-'.$payment->order_id,
            'callbackURL' => $this->callbackUrl($payment),
            'amount' => number_format($payment->amount, 2, '.', ''),
            'currency' => 'BDT',
            'intent' => 'sale',
            'merchantInvoiceNumber' => $payment->transaction_id,
        ]);

        // bKash's documentation writes this field both ways
        $url = $answer['bkashURL'] ?? $answer['bKashURL'] ?? null;
        if (empty($answer['paymentId']) || ! $url) {
            throw new RuntimeException($this->errorIn($answer));
        }

        return ['paymentId' => $answer['paymentId'], 'url' => $url];
    }

    /**
     * Step 2: finish (execute) the payment. Returns bKash's answer when it is Completed, otherwise null.
     * Execute is never sent twice: if its answer is lost or unclear, we ask with queryPayment() instead.
     *
     * @throws RuntimeException when bKash cannot be reached, so nobody knows yet if the money was taken
     */
    public function executePayment(string $paymentId): ?array
    {
        try {
            $answer = $this->send('/tokenized-checkout/payment/execute', ['paymentId' => $paymentId]);
        } catch (RuntimeException $e) {
            $answer = [];
        }

        if (($answer['transactionStatus'] ?? null) == 'Completed') {
            return $answer;
        }

        return $this->queryPayment($paymentId);
    }

    /**
     * Step 3: the current state of a payment. Returns bKash's answer when it is Completed, otherwise null.
     *
     * @throws RuntimeException when bKash cannot be reached or gives no usable answer
     */
    public function queryPayment(string $paymentId): ?array
    {
        $answer = $this->send('/tokenized-checkout/query/payment', ['paymentId' => $paymentId]);

        if (! isset($answer['transactionStatus'])) {
            throw new RuntimeException($this->errorIn($answer));
        }

        return $answer['transactionStatus'] == 'Completed' ? $answer : null;
    }

    /**
     * Payments of this step where bKash did not answer when we took the money (see PaymentCallbackController):
     * ask bKash again, so the customer never pays the same step twice (also not with cash).
     *
     * Returns null when nothing was paid, 'paid' when the money had arrived, 'unknown' when bKash still does not answer.
     */
    public function settleUnconfirmed(Order $order, string $type): ?string
    {
        $payments = $order->payments()->where('type', $type)->where('status', Payment::PENDING)
            ->where('gateway_response->unconfirmed', true)->get();

        foreach ($payments as $payment) {
            try {
                $answer = $this->queryPayment($payment->gateway_response['paymentId']);
            } catch (RuntimeException $e) {
                return 'unknown';
            }

            if ($answer && $this->matches($answer, $payment)) {
                $payment->markAsPaid($answer);

                return 'paid';
            }

            $payment->markAsFailed(['answer' => $answer]); // bKash says: no money was taken
        }

        return null;
    }

    /** True only if bKash's answer is for THIS payment: same transaction, same amount, in BDT. */
    public function matches(array $answer, Payment $payment): bool
    {
        // execute calls the field merchantInvoiceNumber, query calls it merchantInvoice
        $invoice = $answer['merchantInvoiceNumber'] ?? $answer['merchantInvoice'] ?? null;

        // Compare money with a small tolerance (6000 and "6000.00" are the same).
        return $invoice === $payment->transaction_id
            && ($answer['currency'] ?? null) === 'BDT'
            && abs((float) ($answer['amount'] ?? 0) - (float) $payment->amount) <= 0.01;
    }

    // ---------------------------------------------------------------------
    // Helper methods (used only inside this class)
    // ---------------------------------------------------------------------

    /**
     * Where bKash sends the customer's browser afterwards. Our transaction ID is part of the path;
     * bKash adds ?paymentID=...&status=success|failure|cancel itself.
     */
    private function callbackUrl(Payment $payment): string
    {
        $base = config('services.bkash.callback_url') ?: url('/api/payment/bkash/callback');

        return rtrim($base, '/').'/'.$payment->transaction_id;
    }

    /**
     * The login token (id_token) that every other call needs. It is valid for 60 minutes, and bKash
     * blocks the app for an hour if we ask for more than two in one hour. So we keep it for 50 minutes.
     */
    private function token(): string
    {
        $token = Cache::get(self::TOKEN_KEY);
        if ($token) {
            return $token;
        }

        $answer = $this->post($this->client()->withHeaders([
            'username' => config('services.bkash.username'),
            'password' => config('services.bkash.password'),
        ]), '/tokenized-checkout/auth/grant-token', [
            'app_key' => config('services.bkash.app_key'),
            'app_secret' => config('services.bkash.app_secret'),
        ]);

        if (empty($answer['id_token'])) {
            throw new RuntimeException('bKash login failed: '.$this->errorIn($answer));
        }

        Cache::put(self::TOKEN_KEY, $answer['id_token'], now()->addMinutes(50));

        return $answer['id_token'];
    }

    /** Sends one request with the token and the app key. Returns bKash's JSON answer. */
    private function send(string $path, array $data): array
    {
        return $this->post($this->client()->withHeaders([
            'Authorization' => $this->token(),
            'X-App-Key' => config('services.bkash.app_key'),
        ]), $path, $data);
    }

    /** bKash asks for a 30 second timeout. No automatic retry: a repeated call could be a second payment. */
    private function client(): PendingRequest
    {
        return Http::acceptJson()->connectTimeout(10)->timeout(30);
    }

    private function post(PendingRequest $client, string $path, array $data): array
    {
        try {
            $response = $client->post(rtrim(config('services.bkash.base_url'), '/').$path, $data);
        } catch (ConnectionException $e) {
            report($e);
            throw new RuntimeException('Could not reach bKash. Please try again in a few minutes.', 0, $e);
        }

        // The saved token is no longer accepted: forget it, the next call logs in again.
        if ($response->status() == 401) {
            Cache::forget(self::TOKEN_KEY);
        }

        // bKash's error texts can contain a raw line break, which is not valid JSON: make it a space first.
        $answer = json_decode(preg_replace('/[\x00-\x1F]+/', ' ', $response->body()), true);

        return is_array($answer) ? $answer : [];
    }

    /** bKash's own error text, e.g. "Invalid currency." */
    private function errorIn(array $answer): string
    {
        return trim($answer['errorMessageEn'] ?? $answer['statusMessage'] ?? $answer['message'] ?? 'bKash gave no answer.');
    }
}
