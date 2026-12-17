<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Payment;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\FakesBkash;
use Tests\TestCase;

/**
 * Day 49: the payment flow from start to end, with a pretend bKash sandbox (see FakesBkash).
 * No internet, no real money. The flow is written in docs/code_review_day49_payment_module.md.
 */
class PaymentFlowTest extends TestCase
{
    use FakesBkash, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fakeBkash();
    }

    public function test_the_30_and_70_percent_payments_take_an_order_from_accepted_to_fully_paid(): void
    {
        $order = $this->makeOrder(Order::ACCEPTED); // price 20000
        $customer = $order->customer;

        // --- 30%: start -> bKash page -> browser comes back -> executed -> Advance Paid
        $this->actingAs($customer)->post('/customer/orders/'.$order->id.'/pay-advance')
            ->assertRedirect('https://sandbox.payment.bkash.com/?paymentId=TR-1');

        $advance = Payment::where('type', Payment::TYPE_ADVANCE)->firstOrFail();
        $this->assertEquals(Payment::PENDING, $advance->status);
        $this->assertEquals(6000, $advance->amount);
        $this->assertMatchesRegularExpression('/^WDC-'.$order->id.'-[A-Z0-9]{10}$/', $advance->transaction_id);

        // What we told bKash
        Http::assertSent(fn (Request $request) => str_ends_with($request->url(), '/payment/create')
            && $request->hasHeader('Authorization', 'test-token')
            && $request->hasHeader('X-App-Key', 'test-key')
            && $request['merchantInvoiceNumber'] === $advance->transaction_id
            && $request['amount'] === '6000.00'
            && $request['currency'] === 'BDT'
            && $request['callbackURL'] === url('/api/payment/bkash/callback/'.$advance->transaction_id));

        $this->bkashReturns($advance, 'success')
            ->assertRedirect(url('/customer/orders').'?payment=success&order='.$order->id);

        $this->assertEquals(Payment::PAID, $advance->fresh()->status);
        $this->assertEquals(Order::ADVANCE_PAID, $order->fresh()->status);

        // The 70% cannot be paid yet (the preview is not approved)
        $this->actingAs($customer)->post('/customer/orders/'.$order->id.'/pay-final')->assertSessionHas('error');
        $this->assertEquals(1, Payment::count());

        // --- the work goes on; the customer approves the preview
        $order->status = Order::PREVIEW_APPROVED;
        $order->save();

        // --- 70%
        $this->actingAs($customer)->post('/customer/orders/'.$order->id.'/pay-final')
            ->assertRedirect('https://sandbox.payment.bkash.com/?paymentId=TR-2');

        $final = Payment::where('type', Payment::TYPE_FINAL)->firstOrFail();
        $this->assertEquals(14000, $final->amount);
        $this->bkashReturns($final, 'success');

        $this->assertEquals(Payment::PAID, $final->fresh()->status);
        $this->assertEquals(Order::FULLY_PAID, $order->fresh()->status);

        // The two payments add up to the price, and the order can now be delivered
        $this->assertEquals(20000, Payment::where('status', Payment::PAID)->sum('amount'));
        $this->assertTrue($order->fresh()->canBeDelivered());

        // bKash allows only two logins per hour: one token was enough for everything
        $this->assertBkashCalls('auth/grant-token', 1);
    }

    public function test_paying_on_two_open_payment_pages_takes_the_money_only_once(): void
    {
        $order = $this->makeOrder(Order::ACCEPTED);
        $this->actingAs($order->customer);
        $this->post('/customer/orders/'.$order->id.'/pay-advance');
        $this->post('/customer/orders/'.$order->id.'/pay-advance');
        [$first, $second] = Payment::orderBy('id')->get()->all();

        $this->bkashReturns($first, 'success')->assertRedirectContains('payment=success');
        $this->bkashReturns($second, 'success')->assertRedirectContains('payment=failed');

        $this->assertEquals(Payment::PAID, $first->fresh()->status);
        $this->assertEquals(Payment::FAILED, $second->fresh()->status); // never executed, so no money moved
        $this->assertEquals(Order::ADVANCE_PAID, $order->fresh()->status);
        $this->assertBkashCalls('payment/execute', 1);
    }

    public function test_a_payment_that_bkash_rejects_when_starting_is_marked_failed(): void
    {
        $this->bkashCreateError = 'Invalid currency.';
        $order = $this->makeOrder(Order::ACCEPTED);

        $this->actingAs($order->customer)->post('/customer/orders/'.$order->id.'/pay-advance')
            ->assertSessionHas('error');

        $payment = Payment::firstOrFail();
        $this->assertEquals(Payment::FAILED, $payment->status);
        $this->assertEquals('Invalid currency.', $payment->gateway_response['error']);
        $this->assertEquals(Order::ACCEPTED, $order->fresh()->status);
    }

    public function test_when_bkash_cannot_be_reached_the_customer_sees_a_message_not_an_error_page(): void
    {
        $this->bkashDown = ['auth/grant-token'];
        $order = $this->makeOrder(Order::ACCEPTED);

        $this->actingAs($order->customer)->post('/customer/orders/'.$order->id.'/pay-advance')
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertEquals(Payment::FAILED, Payment::firstOrFail()->status);
        $this->assertEquals(Order::ACCEPTED, $order->fresh()->status); // the customer can try again
    }

    public function test_the_reason_is_saved_when_the_bkash_keys_are_wrong(): void
    {
        // The real sandbox answers with a line break inside the text, which is not valid JSON
        $this->bkashLoginAnswer = "{\"statusCode\": \"9999\", \"statusMessage\": \"Invalid access credentials.\n\"}";
        $order = $this->makeOrder(Order::ACCEPTED);

        $this->actingAs($order->customer)->post('/customer/orders/'.$order->id.'/pay-advance')->assertSessionHas('error');

        $this->assertEquals('bKash login failed: Invalid access credentials.', Payment::firstOrFail()->gateway_response['error']);
    }

    private function makeOrder(string $status): Order
    {
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER]);
        $service = Service::create(['name' => 'Business Website', 'description' => 'A company website.', 'is_active' => true]);

        return Order::create([
            'customer_id' => $customer->id, 'service_id' => $service->id,
            'requirements' => 'A simple company website with five pages.',
            'status' => $status, 'price' => 20000, 'deadline' => now()->addDays(30)->toDateString(),
        ]);
    }
}
