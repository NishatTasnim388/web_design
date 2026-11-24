<?php

namespace App\Services;

use App\Models\Payment;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Talks to the bKash Tokenized Checkout API (Adapter pattern, like SslCommerzService).
 *
 * Three calls are used:
 *  1. getToken()       -> logs in to bKash with our keys and gets a short-lived "id_token".
 *  2. createPayment()  -> asks bKash for a payment page (bkashURL) for this payment.
 *  3. executePayment() -> after the customer pays, finishes the payment and returns bKash's answer.
 *     We never trust "status=success" in the browser alone, because anyone can type that URL.
 */
class BkashService
{
    /** True when all bKash keys are filled in .env. */
    public function isConfigured(): bool
    {
        return filled(config('services.bkash.username'))
            && filled(config('services.bkash.password'))
            && filled(config('services.bkash.app_key'))
            && filled(config('services.bkash.app_secret'));
    }

    /**
     * Step 1: create a bKash payment. Returns ['paymentID' => ..., 'bkashURL' => ...].
     *
     * @throws RuntimeException when bKash refuses the request
     */
    public function createPayment(Payment $payment, string $callbackUrl): array
    {
        $response = $this->send('/tokenized/checkout/create', [
            'mode' => '0011',                      // 0011 = normal checkout (no saved wallet)
            'payerReference' => 'order-'.$payment->order_id,
            'callbackURL' => $callbackUrl,         // bKash sends the customer back here
            'amount' => number_format($payment->amount, 2, '.', ''),
            'currency' => 'BDT',
            'intent' => 'sale',
            'merchantInvoiceNumber' => $payment->transaction_id,
        ]);

        if (empty($response['paymentID']) || empty($response['bkashURL'])) {
            throw new RuntimeException($response['statusMessage'] ?? 'bKash did not respond.');
        }

        return [
            'paymentID' => $response['paymentID'],
            'bkashURL' => $response['bkashURL'],
        ];
    }

    /**
     * Step 2: finish (execute) the payment after the customer approved it on the bKash page.
     * Returns bKash's answer when the payment is Completed, otherwise null.
     */
    public function executePayment(string $paymentId): ?array
    {
        $answer = $this->send('/tokenized/checkout/execute', ['paymentID' => $paymentId]);

        // If "execute" was already done before (e.g. page refreshed), ask for the status instead.
        if (($answer['transactionStatus'] ?? null) != 'Completed') {
            $answer = $this->send('/tokenized/checkout/payment/status', ['paymentID' => $paymentId]);
        }

        if (($answer['transactionStatus'] ?? null) == 'Completed') {
            return $answer;
        }

        return null;
    }

    // ---------------------------------------------------------------------
    // Helper methods (used only inside this class)
    // ---------------------------------------------------------------------

    /** Logs in to bKash and returns the id_token that every other call needs. */
    private function getToken(): string
    {
        $response = Http::withHeaders([
            'username' => config('services.bkash.username'),
            'password' => config('services.bkash.password'),
        ])->acceptJson()->timeout(30)->post($this->url('/tokenized/checkout/token/grant'), [
            'app_key' => config('services.bkash.app_key'),
            'app_secret' => config('services.bkash.app_secret'),
        ]);

        $token = $response->json('id_token');
        if (! $token) {
            throw new RuntimeException('Could not log in to bKash.');
        }

        return $token;
    }

    /** Sends one POST request to bKash with the token and app key. Returns the JSON answer. */
    private function send(string $path, array $data): array
    {
        $response = Http::withHeaders([
            'Authorization' => $this->getToken(),
            'X-APP-Key' => config('services.bkash.app_key'),
        ])->acceptJson()->timeout(30)->post($this->url($path), $data);

        $answer = $response->json();
        if (! is_array($answer)) {
            return [];
        }

        return $answer;
    }

    /** Full address, e.g. https://tokenized.sandbox.bka.sh/v1.2.0-beta/tokenized/checkout/create */
    private function url(string $path): string
    {
        return rtrim(config('services.bkash.base_url'), '/').$path;
    }
}
