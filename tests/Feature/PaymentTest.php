<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Payment;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\FakesBkash;
use Tests\TestCase;

/**
 * Day 25: feature tests for the payment rules (Week 5).
 *
 *   1. 30% advance     only after the offer is accepted; the amount is 30% of the price
 *   2. Confirmation    a payment is Paid only when the gateway really says so (same transaction,
 *                      same amount, BDT); a refreshed page counts only once
 *   3. No answer       when bKash does not answer, the payment waits and the customer cannot pay twice
 *   4. 70% final       only after the preview is approved; paid -> order Fully Paid
 *
 * No real money and no internet: Http::fake() gives the answers bKash would give (see FakesBkash).
 */
class PaymentTest extends TestCase
{
    use FakesBkash, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fakeBkash();
    }

    // ---------------------------------------------------------------------
    // 1. 30% advance
    // ---------------------------------------------------------------------

    public function test_advance_payment_is_30_percent_and_opens_the_gateway(): void
    {
        $order = $this->makeOrder(Order::ACCEPTED); // price 20000

        $response = $this->actingAs($order->customer)->post('/customer/orders/'.$order->id.'/pay-advance');

        $response->assertRedirect('https://sandbox.payment.bkash.com/?paymentId=TR-1');
        $payment = Payment::first();
        $this->assertEquals(Payment::TYPE_ADVANCE, $payment->type);
        $this->assertEquals(6000, $payment->amount);
        $this->assertEquals(Payment::PENDING, $payment->status);
    }

    public function test_no_advance_payment_when_the_gateway_is_not_set_up(): void
    {
        config(['services.bkash.app_key' => null]);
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
    // 2. Confirmation (the customer comes back from bKash)
    // ---------------------------------------------------------------------

    public function test_a_completed_advance_payment_moves_the_order_to_advance_paid(): void
    {
        $order = $this->makeOrder(Order::ACCEPTED);
        $payment = $this->makePayment($order, Payment::TYPE_ADVANCE, 6000);

        $this->bkashReturns($payment, 'success')->assertRedirectContains('payment=success');

        $this->assertEquals(Payment::PAID, $payment->fresh()->status);
        $this->assertNotNull($payment->fresh()->paid_at);
        $this->assertEquals('TRX-'.$payment->transaction_id, $payment->fresh()->gateway_response['trxId']);
        $this->assertEquals(Order::ADVANCE_PAID, $order->fresh()->status);
    }

    public function test_the_same_payment_is_never_confirmed_twice(): void
    {
        $order = $this->makeOrder(Order::ACCEPTED);
        $payment = $this->makePayment($order, Payment::TYPE_ADVANCE, 6000);

        // The customer refreshes the page after paying.
        $this->bkashReturns($payment, 'success');
        $paidAt = $payment->fresh()->paid_at;
        $this->bkashReturns($payment, 'success')->assertRedirectContains('payment=success');

        $this->assertEquals(1, Payment::where('status', Payment::PAID)->count());
        $this->assertEquals($paidAt, $payment->fresh()->paid_at); // not changed the second time
        $this->assertBkashCalls('payment/execute', 1);
    }

    public function test_failure_and_cancel_close_the_payment_without_taking_money(): void
    {
        $order = $this->makeOrder(Order::ACCEPTED);
        $failed = $this->makePayment($order, Payment::TYPE_ADVANCE, 6000);
        $cancelled = $this->makePayment($order, Payment::TYPE_ADVANCE, 6000);

        $this->bkashReturns($failed, 'failure')->assertRedirectContains('payment=failed');
        $this->bkashReturns($cancelled, 'cancel')->assertRedirectContains('payment=cancelled');

        $this->assertEquals(Payment::FAILED, $failed->fresh()->status);
        $this->assertEquals(Payment::FAILED, $cancelled->fresh()->status);
        $this->assertEquals(Order::ACCEPTED, $order->fresh()->status);
        $this->assertBkashCalls('payment/execute', 0);
    }

    // ---------------------------------------------------------------------
    // 3. bKash does not answer
    // ---------------------------------------------------------------------

    public function test_when_execute_gives_no_answer_the_payment_is_confirmed_by_asking_bkash(): void
    {
        $order = $this->makeOrder(Order::ACCEPTED);
        $payment = $this->makePayment($order, Payment::TYPE_ADVANCE, 6000);
        $this->bkashDown = ['payment/execute'];
        $this->bkashStatus = 'Completed'; // the money was taken, only the answer was lost

        $this->bkashReturns($payment, 'success')->assertRedirectContains('payment=success');

        $this->assertEquals(Payment::PAID, $payment->fresh()->status);
        $this->assertEquals(Order::ADVANCE_PAID, $order->fresh()->status);
    }

    public function test_an_unconfirmed_payment_stays_pending_and_is_settled_before_paying_again(): void
    {
        $order = $this->makeOrder(Order::ACCEPTED);
        $payment = $this->makePayment($order, Payment::TYPE_ADVANCE, 6000);
        $this->bkashDown = ['payment/execute', 'query/payment'];

        $this->bkashReturns($payment, 'success')->assertRedirectContains('payment=checking');
        $this->assertEquals(Payment::PENDING, $payment->fresh()->status);
        $this->actingAs($order->customer)->get('/customer/orders?payment=checking&order='.$order->id)
            ->assertOk()->assertSee('Please do not pay again');

        // bKash is still down: a second payment is refused
        $payUrl = '/customer/orders/'.$order->id.'/pay-advance';
        $this->post($payUrl)->assertSessionHas('error');
        $this->assertEquals(1, Payment::count());

        // bKash is back and says the first payment was Completed: no second payment is made
        $this->bkashDown = [];
        $this->bkashStatus = 'Completed';
        $this->post($payUrl)->assertSessionHas('success');
        $this->assertEquals(1, Payment::count());
        $this->assertEquals(Payment::PAID, $payment->fresh()->status);
        $this->assertEquals(Order::ADVANCE_PAID, $order->fresh()->status);
        $this->assertBkashCalls('payment/execute', 1);
    }

    public function test_after_an_unconfirmed_payment_that_took_no_money_the_customer_can_pay_again(): void
    {
        $order = $this->makeOrder(Order::ACCEPTED);
        $payment = $this->makePayment($order, Payment::TYPE_ADVANCE, 6000);
        $this->bkashDown = ['payment/execute', 'query/payment'];
        $this->bkashReturns($payment, 'success');

        $this->bkashDown = []; // bKash answers again: the payment was never completed (Initiated)
        $this->actingAs($order->customer)->post('/customer/orders/'.$order->id.'/pay-advance')
            ->assertRedirectContains('sandbox.payment.bkash.com');

        $this->assertEquals(Payment::FAILED, $payment->fresh()->status);
        $this->assertEquals(1, Payment::where('status', Payment::PENDING)->count());
    }

    // ---------------------------------------------------------------------
    // 4. 70% final payment
    // ---------------------------------------------------------------------

    public function test_final_payment_only_after_the_preview_is_approved(): void
    {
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
        $order = $this->makeOrder(Order::PREVIEW_APPROVED); // price 20000

        $response = $this->actingAs($order->customer)->post('/customer/orders/'.$order->id.'/pay-final');

        $response->assertRedirect('https://sandbox.payment.bkash.com/?paymentId=TR-1');
        $payment = Payment::first();
        $this->assertEquals(Payment::TYPE_FINAL, $payment->type);
        $this->assertEquals(14000, $payment->amount);
    }

    public function test_a_valid_final_payment_moves_the_order_to_fully_paid(): void
    {
        $order = $this->makeOrder(Order::PREVIEW_APPROVED);
        $payment = $this->makePayment($order, Payment::TYPE_FINAL, 14000);

        $this->bkashReturns($payment, 'success');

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
            'gateway_response' => ['paymentId' => 'TR-'.uniqid()],
            'paid_at' => $status == Payment::PAID ? now() : null,
        ]);
    }
}
