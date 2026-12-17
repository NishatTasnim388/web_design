<?php

namespace Tests\Concerns;

use App\Models\Payment;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;

/** A pretend bKash sandbox for the payment tests: no internet, no real money. Answers look like bKash API v2. */
trait FakesBkash
{
    /** Calls that get no answer (timeout), e.g. ['payment/execute'] */
    protected array $bkashDown = [];

    /** What the query call says about a payment */
    protected string $bkashStatus = 'Initiated';

    /** Changed fields in the answer, e.g. ['amount' => '10.00'] */
    protected array $bkashChanges = [];

    /** True: bKash refuses to take the money */
    protected bool $bkashRefusesExecute = false;

    /** When set, bKash refuses to create a payment with this message */
    protected ?string $bkashCreateError = null;

    /** When set, bKash answers the login with this text instead of a token */
    protected ?string $bkashLoginAnswer = null;

    /** Every call our server made, also the ones that got no answer */
    private array $bkashCalls = [];

    protected function fakeBkash(): void
    {
        config(['services.bkash' => [
            'base_url' => 'https://tokenized.sandbox.bka.sh/v2',
            'username' => 'test-user', 'password' => 'test-password',
            'app_key' => 'test-key', 'app_secret' => 'test-secret', 'callback_url' => null,
        ]]);

        Http::preventStrayRequests();
        Http::fake(function (Request $request) {
            $path = str_replace('https://tokenized.sandbox.bka.sh/v2/tokenized-checkout/', '', $request->url());
            $this->bkashCalls[] = $path;
            if (in_array($path, $this->bkashDown)) {
                throw new ConnectionException('cURL error 28: Connection timed out');
            }

            return match ($path) {
                'auth/grant-token' => Http::response($this->bkashLoginAnswer ?? ['statusCode' => '0000', 'id_token' => 'test-token', 'expires_in' => 3600]),
                'payment/create' => $this->createAnswer($request),
                'payment/execute' => $this->bkashRefusesExecute
                    ? Http::response(['externalCode' => '2056', 'errorMessageEn' => 'Invalid Payment State'])
                    : $this->paymentAnswer($request, 'Completed', 'merchantInvoiceNumber'),
                'query/payment' => $this->paymentAnswer($request, $this->bkashStatus, 'merchantInvoice'),
            };
        });
    }

    /** The customer's browser comes back from bKash with this status. */
    protected function bkashReturns(Payment $payment, string $status): TestResponse
    {
        return $this->get('/api/payment/bkash/callback/'.$payment->transaction_id
            .'?paymentID='.($payment->fresh()->gateway_response['paymentId'] ?? '').'&status='.$status.'&signature=abc');
    }

    /** How many times our server made this bKash call. */
    protected function assertBkashCalls(string $path, int $times): void
    {
        $this->assertCount($times, array_keys($this->bkashCalls, $path));
    }

    private function createAnswer(Request $request)
    {
        if ($this->bkashCreateError) {
            return Http::response(['externalCode' => '2007', 'errorMessageEn' => $this->bkashCreateError]);
        }

        $id = 'TR-'.Payment::count();

        return Http::response([
            'paymentId' => $id,
            'bkashURL' => 'https://sandbox.payment.bkash.com/?paymentId='.$id,
            'transactionStatus' => 'Initiated',
        ]);
    }

    private function paymentAnswer(Request $request, string $status, string $invoiceField)
    {
        $payment = Payment::where('gateway_response->paymentId', $request['paymentId'])->firstOrFail();

        return Http::response(array_merge([
            'paymentId' => $request['paymentId'],
            'trxId' => $status == 'Completed' ? 'TRX-'.$payment->transaction_id : null,
            'transactionStatus' => $status,
            'amount' => number_format($payment->amount, 2, '.', ''),
            'currency' => 'BDT',
            $invoiceField => $payment->transaction_id,
        ], $this->bkashChanges));
    }
}
