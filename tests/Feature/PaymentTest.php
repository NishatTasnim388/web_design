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
 * Day 25: feature tests for the payment rules (Week 5).
 *
 *   1. 30% advance     only after the offer is accepted; the amount is 30% of the price
 *   2. Confirmation    a payment is Paid only when the gateway really says so (same transaction,
 *                      same amount, BDT); success + IPN or two successes count only once
 *   3. IPN             SSLCOMMERZ's server can confirm a payment when the browser never came back
 *   4. 70% final       only after the preview is approved; paid -> order Fully Paid
 *
 * No real money and no internet: Http::fake() gives the answers SSLCOMMERZ would give.
 */
class PaymentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Test keys, so SSLCOMMERZ counts as "set up". Nothing is sent to the real gateway.
        config([
            'services.sslcommerz.store_id' => 'test-store',
            'services.sslcommerz.store_password' => 'test-password',
            'services.sslcommerz.sandbox' => true,
        ]);
    }

    // ---------------------------------------------------------------------
    // 1. 30% advance
    // ---------------------------------------------------------------------

    public function test_advance_payment_is_30_percent_and_opens_the_gateway(): void
    {
        $this->fakeSslcommerzPage();
        $order = $this->makeOrder(Order::ACCEPTED); // price 20000

        $response = $this->actingAs($order->customer)->post('/customer/orders/'.$order->id.'/pay-advance');

        $response->assertRedirect('https://sandbox.sslcommerz.com/pay/test-page');
        $payment = Payment::first();
        $this->assertEquals(Payment::TYPE_ADVANCE, $payment->type);
        $this->assertEquals(6000, $payment->amount);
        $this->assertEquals(Payment::PENDING, $payment->status);
    }

    public function test_no_advance_payment_when_the_gateway_is_not_set_up(): void
    {
        config(['services.sslcommerz.store_id' => null]);
        $order = $this->makeOrder(Order::ACCEPTED);

        $this->actingAs($order->customer)
            ->post('/customer/orders/'.$order->id.'/pay-advance')
            ->assertSessionHas('error');

        $this->assertEquals(0, Payment::count());
    }

    public function test_advance_cannot_be_paid_twice(): void
    {
        $order = $this->makeOrder(Order::ADVANCE_PAID);
        $this->makePayment($order, Payment::TYPE_ADVANCE, 6000, Payment::PAID);

        $this->actingAs($order->customer)
            ->post('/customer/orders/'.$order->id.'/pay-advance')
            ->assertSessionHas('error');

        $this->assertEquals(1, Payment::count());
    }

    // ---------------------------------------------------------------------
    // 2. Confirmation (success page)
    // ---------------------------------------------------------------------

    public function test_a_valid_advance_payment_moves_the_order_to_advance_paid(): void
    {
        $order = $this->makeOrder(Order::ACCEPTED);
        $payment = $this->makePayment($order, Payment::TYPE_ADVANCE, 6000);
        $this->fakeSslcommerzValidation($payment->transaction_id, 6000);

        $response = $this->post('/api/payment/sslcommerz/success', ['tran_id' => $payment->transaction_id, 'val_id' => 'VAL-1']);

        $this->assertStringContainsString('payment=success', $response->headers->get('Location'));
        $this->assertEquals(Payment::PAID, $payment->fresh()->status);
        $this->assertNotNull($payment->fresh()->paid_at);
        $this->assertEquals(Order::ADVANCE_PAID, $order->fresh()->status);
    }

    public function test_a_payment_with_the_wrong_amount_is_not_accepted(): void
    {
        $order = $this->makeOrder(Order::ACCEPTED);
        $payment = $this->makePayment($order, Payment::TYPE_ADVANCE, 6000);
        $this->fakeSslcommerzValidation($payment->transaction_id, 10); // the gateway says only 10 BDT was paid

        $response = $this->post('/api/payment/sslcommerz/success', ['tran_id' => $payment->transaction_id, 'val_id' => 'VAL-1']);

        $this->assertStringContainsString('payment=failed', $response->headers->get('Location'));
        $this->assertEquals(Payment::FAILED, $payment->fresh()->status);
        $this->assertEquals(Order::ACCEPTED, $order->fresh()->status);
    }

    public function test_a_payment_the_gateway_does_not_know_is_not_accepted(): void
    {
        $order = $this->makeOrder(Order::ACCEPTED);
        $payment = $this->makePayment($order, Payment::TYPE_ADVANCE, 6000);
        Http::fake(['*/validator/api/validationserverAPI.php*' => Http::response(['status' => 'INVALID_TRANSACTION'])]);

        $this->post('/api/payment/sslcommerz/success', ['tran_id' => $payment->transaction_id, 'val_id' => 'FAKE']);

        $this->assertEquals(Payment::FAILED, $payment->fresh()->status);
        $this->assertEquals(Order::ACCEPTED, $order->fresh()->status);
    }

    public function test_the_same_payment_is_never_confirmed_twice(): void
    {
        $order = $this->makeOrder(Order::ACCEPTED);
        $payment = $this->makePayment($order, Payment::TYPE_ADVANCE, 6000);
        $this->fakeSslcommerzValidation($payment->transaction_id, 6000);
        $data = ['tran_id' => $payment->transaction_id, 'val_id' => 'VAL-1'];

        // The success page is opened twice (e.g. the customer refreshes it).
        $this->post('/api/payment/sslcommerz/success', $data);
        $paidAt = $payment->fresh()->paid_at;
        $this->post('/api/payment/sslcommerz/success', $data);

        $this->assertEquals(1, Payment::where('status', Payment::PAID)->count());
        $this->assertEquals($paidAt, $payment->fresh()->paid_at); // not changed the second time
        // The second time we did not even ask the gateway again.
        Http::assertSentCount(1);
    }

    public function test_fail_and_cancel_close_the_pending_payment(): void
    {
        $order = $this->makeOrder(Order::ACCEPTED);
        $failed = $this->makePayment($order, Payment::TYPE_ADVANCE, 6000);
        $cancelled = $this->makePayment($order, Payment::TYPE_ADVANCE, 6000);

        $this->post('/api/payment/sslcommerz/fail', ['tran_id' => $failed->transaction_id]);
        $response = $this->post('/api/payment/sslcommerz/cancel', ['tran_id' => $cancelled->transaction_id]);

        $this->assertStringContainsString('payment=cancelled', $response->headers->get('Location'));
        $this->assertEquals(Payment::FAILED, $failed->fresh()->status);
        $this->assertEquals(Payment::FAILED, $cancelled->fresh()->status);
        $this->assertEquals(Order::ACCEPTED, $order->fresh()->status);
    }

    // ---------------------------------------------------------------------
    // 3. IPN (SSLCOMMERZ's server)
    // ---------------------------------------------------------------------

    public function test_ipn_confirms_a_payment_when_the_browser_never_came_back(): void
    {
        $order = $this->makeOrder(Order::ACCEPTED);
        $payment = $this->makePayment($order, Payment::TYPE_ADVANCE, 6000);
        $this->fakeSslcommerzValidation($payment->transaction_id, 6000);

        $response = $this->post('/api/payment/sslcommerz/ipn', [
            'tran_id' => $payment->transaction_id, 'val_id' => 'VAL-1', 'status' => 'VALID',
        ]);

        $response->assertOk();
        $this->assertEquals('OK', $response->getContent());
        $this->assertEquals(Payment::PAID, $payment->fresh()->status);
        $this->assertEquals(Order::ADVANCE_PAID, $order->fresh()->status);
    }

    public function test_ipn_and_success_together_count_only_once(): void
    {
        $order = $this->makeOrder(Order::ACCEPTED);
        $payment = $this->makePayment($order, Payment::TYPE_ADVANCE, 6000);
        $this->fakeSslcommerzValidation($payment->transaction_id, 6000);

        $this->post('/api/payment/sslcommerz/ipn', ['tran_id' => $payment->transaction_id, 'val_id' => 'VAL-1', 'status' => 'VALID']);
        $response = $this->post('/api/payment/sslcommerz/success', ['tran_id' => $payment->transaction_id, 'val_id' => 'VAL-1']);

        $this->assertStringContainsString('payment=success', $response->headers->get('Location'));
        $this->assertEquals(1, Payment::where('status', Payment::PAID)->count());
        $this->assertEquals(Order::ADVANCE_PAID, $order->fresh()->status);
    }

    public function test_a_fake_or_failed_ipn_changes_nothing(): void
    {
        $order = $this->makeOrder(Order::ACCEPTED);
        $payment = $this->makePayment($order, Payment::TYPE_ADVANCE, 6000);
        Http::fake(['*/validator/api/validationserverAPI.php*' => Http::response(['status' => 'INVALID_TRANSACTION'])]);

        // Someone posts "VALID" with a made-up val_id: the gateway says no.
        $this->post('/api/payment/sslcommerz/ipn', ['tran_id' => $payment->transaction_id, 'val_id' => 'FAKE', 'status' => 'VALID'])
            ->assertStatus(400);
        // An IPN that says FAILED: we do not trust it to cancel anything either.
        $this->post('/api/payment/sslcommerz/ipn', ['tran_id' => $payment->transaction_id, 'status' => 'FAILED'])
            ->assertOk();
        // A transaction we never made.
        $this->post('/api/payment/sslcommerz/ipn', ['tran_id' => 'WDC-999-NOPE', 'val_id' => 'X', 'status' => 'VALID'])
            ->assertNotFound();

        $this->assertEquals(Payment::PENDING, $payment->fresh()->status);
        $this->assertEquals(Order::ACCEPTED, $order->fresh()->status);
    }

    // ---------------------------------------------------------------------
    // 4. 70% final payment
    // ---------------------------------------------------------------------

    public function test_final_payment_only_after_the_preview_is_approved(): void
    {
        $this->fakeSslcommerzPage();

        foreach ([Order::ACCEPTED, Order::ADVANCE_PAID, Order::PREVIEW_SENT, Order::FULLY_PAID] as $status) {
            $order = $this->makeOrder($status);

            $this->actingAs($order->customer)
                ->post('/customer/orders/'.$order->id.'/pay-final')
                ->assertSessionHas('error');
        }

        $this->assertEquals(0, Payment::count());
    }

    public function test_final_payment_is_70_percent(): void
    {
        $this->fakeSslcommerzPage();
        $order = $this->makeOrder(Order::PREVIEW_APPROVED); // price 20000

        $response = $this->actingAs($order->customer)->post('/customer/orders/'.$order->id.'/pay-final');

        $response->assertRedirect('https://sandbox.sslcommerz.com/pay/test-page');
        $payment = Payment::first();
        $this->assertEquals(Payment::TYPE_FINAL, $payment->type);
        $this->assertEquals(14000, $payment->amount);
    }

    public function test_a_valid_final_payment_moves_the_order_to_fully_paid(): void
    {
        $order = $this->makeOrder(Order::PREVIEW_APPROVED);
        $payment = $this->makePayment($order, Payment::TYPE_FINAL, 14000);
        $this->fakeSslcommerzValidation($payment->transaction_id, 14000);

        $this->post('/api/payment/sslcommerz/success', ['tran_id' => $payment->transaction_id, 'val_id' => 'VAL-2']);

        $this->assertEquals(Payment::PAID, $payment->fresh()->status);
        $this->assertEquals(Order::FULLY_PAID, $order->fresh()->status);
    }

    public function test_final_payment_cannot_be_paid_twice(): void
    {
        $order = $this->makeOrder(Order::PREVIEW_APPROVED);
        $this->makePayment($order, Payment::TYPE_FINAL, 14000, Payment::PAID);

        $this->actingAs($order->customer)
            ->post('/customer/orders/'.$order->id.'/pay-final')
            ->assertSessionHas('error');

        $this->assertEquals(1, Payment::count());
    }

    public function test_customer_cannot_pay_for_someone_elses_final_payment(): void
    {
        $order = $this->makeOrder(Order::PREVIEW_APPROVED);
        $otherCustomer = User::factory()->create(['role' => User::ROLE_CUSTOMER]);

        $this->actingAs($otherCustomer)->post('/customer/orders/'.$order->id.'/pay-final')->assertNotFound();

        $this->assertEquals(0, Payment::count());
    }

    public function test_the_order_page_shows_the_final_payment_button_only_after_preview_approval(): void
    {
        $approved = $this->makeOrder(Order::PREVIEW_APPROVED);
        $this->actingAs($approved->customer)
            ->get('/customer/orders/'.$approved->id)
            ->assertSee('Final payment (70%)')
            ->assertSee('14,000');

        $sent = $this->makeOrder(Order::PREVIEW_SENT);
        $this->actingAs($sent->customer)
            ->get('/customer/orders/'.$sent->id)
            ->assertDontSee('Final payment (70%)');
    }

    // ---------------------------------------------------------------------
    // Helper methods (used only inside this test file)
    // ---------------------------------------------------------------------

    /** An order in the given status with a price of 20000 (30% = 6000, 70% = 14000). */
    private function makeOrder(string $status): Order
    {
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER]);
        $service = Service::create(['name' => 'Business Website', 'description' => 'A company website.', 'is_active' => true]);

        return Order::create([
            'customer_id' => $customer->id,
            'service_id' => $service->id,
            'requirements' => 'A simple company website with five pages.',
            'status' => $status,
            'price' => 20000,
            'deadline' => now()->addDays(30)->toDateString(),
        ]);
    }

    private function makePayment(Order $order, string $type, float $amount, string $status = Payment::PENDING): Payment
    {
        return Payment::create([
            'order_id' => $order->id,
            'type' => $type,
            'amount' => $amount,
            'status' => $status,
            'transaction_id' => 'WDC-'.$order->id.'-'.uniqid(),
            'paid_at' => $status == Payment::PAID ? now() : null,
        ]);
    }

    /** SSLCOMMERZ answers "here is your payment page". */
    private function fakeSslcommerzPage(): void
    {
        Http::fake([
            '*/gwprocess/v4/api.php' => Http::response([
                'status' => 'SUCCESS',
                'GatewayPageURL' => 'https://sandbox.sslcommerz.com/pay/test-page',
            ]),
        ]);
    }

    /** SSLCOMMERZ's validation API answers VALID for this transaction and amount. */
    private function fakeSslcommerzValidation(string $transactionId, float $amount): void
    {
        Http::fake([
            '*/validator/api/validationserverAPI.php*' => Http::response([
                'status' => 'VALID',
                'tran_id' => $transactionId,
                'amount' => number_format($amount, 2, '.', ''),
                'currency' => 'BDT',
            ]),
        ]);
    }
}
