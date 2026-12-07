<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Payment;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Day 43: more payment rules. The backend never believes the browser: a payment becomes Paid only when
 * SSLCOMMERZ's validation API answers VALID for THIS transaction, THIS amount and BDT (backend verification).
 * PaymentTest already covers the happy paths, the advance with a wrong amount, double confirmation and the IPN.
 */
class PaymentVerificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.sslcommerz.store_id' => 'test-store', 'services.sslcommerz.store_password' => 'test-password']);
    }

    public function test_an_answer_in_another_currency_is_not_accepted(): void
    {
        [$order, $payment] = $this->pendingAdvance();
        $this->fakeValidation(['tran_id' => $payment->transaction_id, 'amount' => '6000.00', 'currency' => 'USD']);

        $this->post('/api/payment/sslcommerz/success', ['tran_id' => $payment->transaction_id, 'val_id' => 'VAL-1']);

        $this->assertEquals(Payment::FAILED, $payment->fresh()->status);
        $this->assertEquals(Order::ACCEPTED, $order->fresh()->status);
    }

    public function test_an_answer_for_another_transaction_is_not_accepted(): void
    {
        [$order, $payment] = $this->pendingAdvance();
        // The gateway confirms a real payment, but it belongs to a different transaction
        $this->fakeValidation(['tran_id' => 'WDC-999-OTHER', 'amount' => '6000.00', 'currency' => 'BDT']);

        $this->post('/api/payment/sslcommerz/success', ['tran_id' => $payment->transaction_id, 'val_id' => 'VAL-1']);

        $this->assertEquals(Payment::FAILED, $payment->fresh()->status);
        $this->assertEquals(Order::ACCEPTED, $order->fresh()->status);
    }

    public function test_the_success_page_without_a_validation_id_confirms_nothing(): void
    {
        [$order, $payment] = $this->pendingAdvance();
        Http::fake(); // any call to the gateway would show up in assertNothingSent

        // Someone opens the success address by hand, with no val_id from the gateway
        $response = $this->post('/api/payment/sslcommerz/success', ['tran_id' => $payment->transaction_id]);

        $this->assertStringContainsString('payment=failed', $response->headers->get('Location'));
        $this->assertNotEquals(Payment::PAID, $payment->fresh()->status);
        $this->assertEquals(Order::ACCEPTED, $order->fresh()->status);
        Http::assertNothingSent();
    }

    public function test_the_success_page_for_an_unknown_transaction_changes_nothing(): void
    {
        [$order, $payment] = $this->pendingAdvance();

        $response = $this->post('/api/payment/sslcommerz/success', ['tran_id' => 'WDC-999-NOPE', 'val_id' => 'X']);

        $this->assertStringContainsString('payment=failed', $response->headers->get('Location'));
        $this->assertEquals(Payment::PENDING, $payment->fresh()->status);
        $this->assertEquals(Order::ACCEPTED, $order->fresh()->status);
    }

    public function test_a_final_payment_with_the_wrong_amount_does_not_make_the_order_fully_paid(): void
    {
        $order = $this->makeOrder(Order::PREVIEW_APPROVED);
        $payment = $this->makePayment($order, Payment::TYPE_FINAL, 14000);
        // The gateway says only the 30% amount (6000) was paid
        $this->fakeValidation(['tran_id' => $payment->transaction_id, 'amount' => '6000.00', 'currency' => 'BDT']);

        $this->post('/api/payment/sslcommerz/success', ['tran_id' => $payment->transaction_id, 'val_id' => 'VAL-1']);

        $this->assertEquals(Payment::FAILED, $payment->fresh()->status);
        $this->assertEquals(Order::PREVIEW_APPROVED, $order->fresh()->status);
    }

    public function test_a_valid_answer_is_accepted_when_the_amount_has_decimals(): void
    {
        [$order, $payment] = $this->pendingAdvance();
        // "6000.00" from the gateway and 6000 in our database are the same money
        $this->fakeValidation(['tran_id' => $payment->transaction_id, 'amount' => '6000.00', 'currency' => 'BDT']);

        $this->post('/api/payment/sslcommerz/success', ['tran_id' => $payment->transaction_id, 'val_id' => 'VAL-1']);

        $this->assertEquals(Payment::PAID, $payment->fresh()->status);
        $this->assertEquals(Order::ADVANCE_PAID, $order->fresh()->status);
    }

    public function test_a_confirmed_advance_does_not_move_an_order_that_is_not_waiting_for_it(): void
    {
        // The advance is Paid by the gateway, but the order is no longer Accepted: the order must not jump back
        $order = $this->makeOrder(Order::PREVIEW_SENT);
        $payment = $this->makePayment($order, Payment::TYPE_ADVANCE, 6000);
        $this->fakeValidation(['tran_id' => $payment->transaction_id, 'amount' => '6000.00', 'currency' => 'BDT']);

        $this->post('/api/payment/sslcommerz/success', ['tran_id' => $payment->transaction_id, 'val_id' => 'VAL-1']);

        $this->assertEquals(Order::PREVIEW_SENT, $order->fresh()->status);
    }

    public function test_the_payment_callbacks_need_no_login(): void
    {
        // SSLCOMMERZ is not a logged-in user: the callbacks must answer, not redirect to /login
        $this->post('/api/payment/sslcommerz/ipn', ['tran_id' => 'WDC-999-NOPE'])->assertNotFound();
        $this->post('/api/payment/sslcommerz/fail', ['tran_id' => 'WDC-999-NOPE'])
            ->assertRedirectContains('/customer/orders?payment=failed');
    }

    // ---------------------------------------------------------------------
    // Helper methods
    // ---------------------------------------------------------------------

    private function pendingAdvance(): array
    {
        $order = $this->makeOrder(Order::ACCEPTED);

        return [$order, $this->makePayment($order, Payment::TYPE_ADVANCE, 6000)];
    }

    private function makeOrder(string $status): Order
    {
        $service = Service::firstOrCreate(['name' => 'Business Website'], ['description' => 'A company website.', 'is_active' => true]);

        return Order::create([
            'customer_id' => User::factory()->create(['role' => User::ROLE_CUSTOMER])->id,
            'service_id' => $service->id,
            'requirements' => 'A simple company website with five pages.',
            'status' => $status,
            'price' => 20000,
            'deadline' => now()->addDays(30)->toDateString(),
        ]);
    }

    private function makePayment(Order $order, string $type, float $amount): Payment
    {
        return Payment::create([
            'order_id' => $order->id,
            'type' => $type,
            'amount' => $amount,
            'status' => Payment::PENDING,
            'transaction_id' => 'WDC-'.$order->id.'-'.uniqid(),
        ]);
    }

    /** SSLCOMMERZ's validation API answers VALID with these details. */
    private function fakeValidation(array $details): void
    {
        Http::fake([
            '*/validator/api/validationserverAPI.php*' => Http::response(array_merge(['status' => 'VALID'], $details)),
        ]);
    }
}
