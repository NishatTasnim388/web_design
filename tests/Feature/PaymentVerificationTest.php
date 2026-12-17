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
 * Day 43: more payment rules. The backend never believes the browser: a payment becomes Paid only when
 * bKash itself answers Completed for THIS transaction, THIS amount and BDT (backend verification).
 * PaymentTest already covers the happy paths, double confirmation and a bKash that does not answer.
 */
class PaymentVerificationTest extends TestCase
{
    use FakesBkash, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fakeBkash();
    }

    public function test_an_answer_in_another_currency_is_not_accepted(): void
    {
        [$order, $payment] = $this->pendingAdvance();
        $this->bkashChanges = ['amount' => '6000.00', 'currency' => 'USD'];

        $this->bkashReturns($payment, 'success');

        $this->assertEquals(Payment::FAILED, $payment->fresh()->status);
        $this->assertEquals(Order::ACCEPTED, $order->fresh()->status);
    }

    public function test_an_answer_for_another_transaction_is_not_accepted(): void
    {
        [$order, $payment] = $this->pendingAdvance();
        // The gateway confirms a real payment, but it belongs to a different transaction
        $this->bkashChanges = ['merchantInvoiceNumber' => 'WDC-999-OTHER', 'amount' => '6000.00', 'currency' => 'BDT'];

        $this->bkashReturns($payment, 'success');

        $this->assertEquals(Payment::FAILED, $payment->fresh()->status);
        $this->assertEquals(Order::ACCEPTED, $order->fresh()->status);
    }

    public function test_an_advance_with_the_wrong_amount_is_not_accepted(): void
    {
        [$order, $payment] = $this->pendingAdvance();
        $this->bkashChanges = ['amount' => '10.00']; // bKash says only 10 BDT was paid

        $this->bkashReturns($payment, 'success')->assertRedirectContains('payment=failed');

        $this->assertEquals(Payment::FAILED, $payment->fresh()->status);
        $this->assertEquals(Order::ACCEPTED, $order->fresh()->status);
    }

    public function test_typing_status_success_in_the_address_confirms_nothing(): void
    {
        [$order, $payment] = $this->pendingAdvance();
        $this->bkashStatus = 'Initiated'; // the customer never entered the PIN on the bKash page
        $this->bkashRefusesExecute = true;

        $this->bkashReturns($payment, 'success')->assertRedirectContains('payment=failed');

        $this->assertEquals(Payment::FAILED, $payment->fresh()->status);
        $this->assertEquals(Order::ACCEPTED, $order->fresh()->status);
    }

    public function test_a_callback_for_an_unknown_transaction_changes_nothing(): void
    {
        [$order, $payment] = $this->pendingAdvance();

        $this->get('/api/payment/bkash/callback/WDC-999-NOPE?paymentID=X&status=success')
            ->assertRedirectContains('payment=failed');

        $this->assertEquals(Payment::PENDING, $payment->fresh()->status);
        $this->assertEquals(Order::ACCEPTED, $order->fresh()->status);
        $this->assertBkashCalls('payment/execute', 0);
    }

    public function test_a_final_payment_with_the_wrong_amount_does_not_make_the_order_fully_paid(): void
    {
        $order = $this->makeOrder(Order::PREVIEW_APPROVED);
        $payment = $this->makePayment($order, Payment::TYPE_FINAL, 14000);
        // The gateway says only the 30% amount (6000) was paid
        $this->bkashChanges = ['amount' => '6000.00', 'currency' => 'BDT'];

        $this->bkashReturns($payment, 'success');

        $this->assertEquals(Payment::FAILED, $payment->fresh()->status);
        $this->assertEquals(Order::PREVIEW_APPROVED, $order->fresh()->status);
    }

    public function test_a_valid_answer_is_accepted_when_the_amount_has_decimals(): void
    {
        [$order, $payment] = $this->pendingAdvance();
        // "6000.00" from the gateway and 6000 in our database are the same money
        $this->bkashChanges = ['amount' => '6000.00', 'currency' => 'BDT'];

        $this->bkashReturns($payment, 'success');

        $this->assertEquals(Payment::PAID, $payment->fresh()->status);
        $this->assertEquals(Order::ADVANCE_PAID, $order->fresh()->status);
    }

    public function test_no_money_is_taken_for_an_order_that_is_not_waiting_for_the_payment(): void
    {
        $order = $this->makeOrder(Order::PREVIEW_SENT); // long past the advance
        $payment = $this->makePayment($order, Payment::TYPE_ADVANCE, 6000);

        $this->bkashReturns($payment, 'success');

        $this->assertEquals(Payment::FAILED, $payment->fresh()->status);
        $this->assertEquals(Order::PREVIEW_SENT, $order->fresh()->status);
        $this->assertBkashCalls('payment/execute', 0);
    }

    public function test_the_payment_callback_needs_no_login(): void
    {
        // The login may have expired while the customer was on the bKash page
        $this->get('/api/payment/bkash/callback/WDC-999-NOPE?status=cancel')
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
            'gateway_response' => ['paymentId' => 'TR-'.uniqid()],
        ]);
    }
}
