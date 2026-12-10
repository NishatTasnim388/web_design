<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Talks to the SSLCOMMERZ payment gateway (Adapter pattern: the rest of the app
 * does not need to know SSLCOMMERZ's field names or URLs).
 *
 * Two calls are used:
 *  1. startSession()  -> asks SSLCOMMERZ for a payment page URL for this payment.
 *  2. validate()      -> after the customer pays, asks SSLCOMMERZ "is this payment really VALID?"
 *     We never trust the browser's "success" alone, because anyone can open that URL.
 */
class SslCommerzService
{
    /** Sandbox (test money) while SSLCZ_SANDBOX=true in .env, the real gateway when it is false. */
    private function baseUrl(): string
    {
        return config('services.sslcommerz.sandbox')
            ? 'https://sandbox.sslcommerz.com'
            : 'https://securepay.sslcommerz.com';
    }

    /** True when the Store ID and Store Password are filled in .env. */
    public function isConfigured(): bool
    {
        return filled(config('services.sslcommerz.store_id'))
            && filled(config('services.sslcommerz.store_password'));
    }

    /**
     * Step 1: create a payment session. Returns the SSLCOMMERZ page URL the customer is sent to.
     *
     * @throws RuntimeException when SSLCOMMERZ refuses the request
     */
    public function startSession(Payment $payment, Order $order): string
    {
        $customer = $order->customer;

        $response = Http::asForm()->timeout(30)->post($this->baseUrl().'/gwprocess/v4/api.php', [
            'store_id' => config('services.sslcommerz.store_id'),
            'store_passwd' => config('services.sslcommerz.store_password'),
            'total_amount' => $payment->amount,
            'currency' => 'BDT',
            'tran_id' => $payment->transaction_id,
            // SSLCOMMERZ sends the customer's browser back to one of these (POST).
            'success_url' => url('/api/payment/sslcommerz/success'),
            'fail_url' => url('/api/payment/sslcommerz/fail'),
            'cancel_url' => url('/api/payment/sslcommerz/cancel'),
            // SSLCOMMERZ's server also calls this (IPN), even if the customer closes the browser.
            'ipn_url' => url('/api/payment/sslcommerz/ipn'),
            'cus_name' => $customer->name,
            'cus_email' => $customer->email,
            'cus_phone' => $customer->phone,
            'cus_add1' => 'Bangladesh',
            'cus_city' => 'Dhaka',
            'cus_country' => 'Bangladesh',
            'shipping_method' => 'NO',
            'product_name' => "Order #{$order->id} - {$payment->type} payment",
            'product_category' => 'Web Design',
            'product_profile' => 'non-physical-goods',
        ]);

        if ($response->json('status') !== 'SUCCESS' || ! $response->json('GatewayPageURL')) {
            throw new RuntimeException($response->json('failedreason') ?? 'The payment gateway did not respond.');
        }

        return $response->json('GatewayPageURL');
    }

    /**
     * Step 2: ask SSLCOMMERZ to confirm a finished payment by its val_id.
     * Returns the gateway's answer, or null if the payment is not valid.
     */
    public function validate(string $valId): ?array
    {
        $response = Http::timeout(30)->get($this->baseUrl().'/validator/api/validationserverAPI.php', [
            'val_id' => $valId,
            'store_id' => config('services.sslcommerz.store_id'),
            'store_passwd' => config('services.sslcommerz.store_password'),
            'format' => 'json',
        ]);

        $data = $response->json();

        // VALID = first confirmation, VALIDATED = already confirmed before. Both mean paid.
        return in_array($data['status'] ?? null, ['VALID', 'VALIDATED'], true) ? $data : null;
    }
}
