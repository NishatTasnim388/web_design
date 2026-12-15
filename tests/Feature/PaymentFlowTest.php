<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Payment;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Tests\TestCase;

/**
 * Day 49: the payment flow from start to end, with a pretend SSLCOMMERZ sandbox.
 *
 * The real sandbox needs a Store ID and password (not set yet), so a fake gateway plays its part:
 * it gives a payment page for the session call, and answers the validation call VALID for the
 * transaction and amount it was asked about (val_id = "VAL-" + the transaction id).
 * No internet, no real money. The flow is written in docs/code_review_day49_payment_module.md.
 */
class PaymentFlowTest extends TestCase
{
    use RefreshDatabase;

    /** What the pretend gateway answers to the session call (a test can change it). */
    private array $sessionAnswer = ['status' => 'SUCCESS', 'GatewayPageURL' => 'https://sandbox.sslcommerz.com/pay/page'];

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.sslcommerz.store_id' => 'test-store',
            'services.sslcommerz.store_password' => 'test-password',
            'services.sslcommerz.sandbox' => true,
        ]);
        $this->fakeGateway();
    }

    public function test_the_30_and_70_percent_payments_take_an_order_from_accepted_to_fully_paid(): void
    {
        $order = $this->makeOrder(Order::ACCEPTED); // price 20000
        $customer = $order->customer;

        // --- 30%: start -> gateway page -> browser comes back -> validated -> Advance Paid
        $this->actingAs($customer)->post('/customer/orders/'.$order->id.'/pay-advance')
            ->assertRedirect('https://sandbox.sslcommerz.com/pay/page');

        $advance = Payment::where('type', Payment::TYPE_ADVANCE)->firstOrFail();
        $this->assertEquals(Payment::PENDING, $advance->status);
        $this->assertEquals(6000, $advance->amount);
        $this->assertMatchesRegularExpression('/^WDC-'.$order->id.'-[A-Z0-9]{10}$/', $advance->transaction_id);

        // What we told the gateway (the session call)
        Http::assertSent(function (Request $request) use ($advance, $order) {
            return str_contains($request->url(), '/gwprocess/v4/api.php')
                && $request['tran_id'] == $advance->transaction_id
                && $request['currency'] == 'BDT'
                && $request['total_amount'] == 6000
                && str_ends_with($request['success_url'], '/api/payment/sslcommerz/success')
                && str_ends_with($request['ipn_url'], '/api/payment/sslcommerz/ipn')
                && $request['cus_email'] == $order->customer->email;
        });

        $this->post('/api/payment/sslcommerz/success', ['tran_id' => $advance->transaction_id, 'val_id' => 'VAL-'.$advance->transaction_id])
            ->assertRedirect(url('/customer/orders').'?payment=success&order='.$order->id);

        $this->assertEquals(Payment::PAID, $advance->fresh()->status);
        $this->assertEquals(Order::ADVANCE_PAID, $order->fresh()->status);

        // The 70% cannot be paid yet (the preview is not approved)
        $this->actingAs($customer)->post('/customer/orders/'.$order->id.'/pay-final')->assertSessionHas('error');
        $this->assertEquals(1, Payment::count());

        // --- the work goes on; the customer approves the preview
        $order->status = Order::PREVIEW_APPROVED;
        $order->save();

        // --- 70%: this time the customer closes the browser, so only the IPN arrives
        $this->actingAs($customer)->post('/customer/orders/'.$order->id.'/pay-final')
            ->assertRedirect('https://sandbox.sslcommerz.com/pay/page');

        $final = Payment::where('type', Payment::TYPE_FINAL)->firstOrFail();
        $this->assertEquals(14000, $final->amount);

        $this->post('/api/payment/sslcommerz/ipn', [
            'tran_id' => $final->transaction_id, 'status' => 'VALID', 'val_id' => 'VAL-'.$final->transaction_id,
        ])->assertOk();

        $this->assertEquals(Payment::PAID, $final->fresh()->status);
        $this->assertEquals(Order::FULLY_PAID, $order->fresh()->status);

        // The two payments add up to the price, and the order can now be delivered
        $this->assertEquals(20000, Payment::where('status', Payment::PAID)->sum('amount'));
        $this->assertTrue($order->fresh()->canBeDelivered());
    }

    public function test_a_fake_failure_sent_to_the_success_address_does_not_block_the_real_payment(): void
    {
        $order = $this->makeOrder(Order::ACCEPTED);
        $payment = $this->pendingPayment($order, Payment::TYPE_ADVANCE, 6000);

        // Somebody who knows the transaction id posts a made-up validation id
        $this->post('/api/payment/sslcommerz/success', ['tran_id' => $payment->transaction_id, 'val_id' => 'MADE-UP'])
            ->assertRedirect();
        $this->assertEquals(Payment::FAILED, $payment->fresh()->status);
        $this->assertEquals(Order::ACCEPTED, $order->fresh()->status);

        // The customer really pays: SSLCOMMERZ's own IPN still confirms the same payment
        $this->post('/api/payment/sslcommerz/ipn', [
            'tran_id' => $payment->transaction_id, 'status' => 'VALID', 'val_id' => 'VAL-'.$payment->transaction_id,
        ])->assertOk();

        $this->assertEquals(Payment::PAID, $payment->fresh()->status);
        $this->assertEquals(Order::ADVANCE_PAID, $order->fresh()->status);
    }

    public function test_two_payment_pages_for_the_same_step_cannot_move_the_order_twice(): void
    {
        // The customer opened two payment pages (two Pending advances) and paid on both.
        $order = $this->makeOrder(Order::ACCEPTED);
        $first = $this->pendingPayment($order, Payment::TYPE_ADVANCE, 6000);
        $second = $this->pendingPayment($order, Payment::TYPE_ADVANCE, 6000);

        foreach ([$first, $second] as $payment) {
            $this->post('/api/payment/sslcommerz/success', ['tran_id' => $payment->transaction_id, 'val_id' => 'VAL-'.$payment->transaction_id]);
        }

        // Both are recorded as Paid (the money did arrive), but the order moved only once.
        // Giving the extra 6000 back is a manual task for the admin (see the review note P1).
        $this->assertEquals(2, Payment::where('type', Payment::TYPE_ADVANCE)->where('status', Payment::PAID)->count());
        $this->assertEquals(Order::ADVANCE_PAID, $order->fresh()->status);
    }

    public function test_a_payment_that_the_gateway_rejects_when_starting_is_marked_failed(): void
    {
        $this->sessionAnswer = ['status' => 'FAILED', 'failedreason' => 'Invalid Store ID'];
        $order = $this->makeOrder(Order::ACCEPTED);

        $this->actingAs($order->customer)->post('/customer/orders/'.$order->id.'/pay-advance')
            ->assertSessionHas('error');

        $payment = Payment::firstOrFail();
        $this->assertEquals(Payment::FAILED, $payment->status);
        $this->assertEquals('Invalid Store ID', $payment->gateway_response['error']);
        $this->assertEquals(Order::ACCEPTED, $order->fresh()->status);
    }

    public function test_when_the_gateway_cannot_be_reached_the_customer_sees_a_message_not_an_error_page(): void
    {
        $this->gatewayIsDown();
        $order = $this->makeOrder(Order::ACCEPTED);

        $this->actingAs($order->customer)->post('/customer/orders/'.$order->id.'/pay-advance')
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertEquals(Payment::FAILED, Payment::firstOrFail()->status);
        $this->assertEquals(Order::ACCEPTED, $order->fresh()->status); // the customer can try again
    }

    public function test_a_payment_stays_pending_when_the_gateway_cannot_be_reached_to_confirm_it(): void
    {
        $this->gatewayIsDown();
        $order = $this->makeOrder(Order::ACCEPTED);
        $payment = $this->pendingPayment($order, Payment::TYPE_ADVANCE, 6000);
        $data = ['tran_id' => $payment->transaction_id, 'val_id' => 'VAL-'.$payment->transaction_id, 'status' => 'VALID'];

        $this->post('/api/payment/sslcommerz/success', $data)
            ->assertRedirect(url('/customer/orders').'?payment=checking&order='.$order->id);
        $this->post('/api/payment/sslcommerz/ipn', $data)->assertStatus(503);

        $this->assertEquals(Payment::PENDING, $payment->fresh()->status);
        $this->assertEquals(Order::ACCEPTED, $order->fresh()->status);

        $this->actingAs($order->customer)->get('/customer/orders?payment=checking&order='.$order->id)
            ->assertOk()->assertSee('Please do not pay again');
    }

    // ---------------------------------------------------------------------

    /** Every call to SSLCOMMERZ times out. Sleep::fake(): no real waiting between the retries. */
    private function gatewayIsDown(): void
    {
        Sleep::fake();
        Http::swap(new Factory()); // forget the pretend gateway from setUp()
        Http::fake(fn () => throw new ConnectionException('cURL error 28: Connection timed out'));
    }

    /**
     * A pretend SSLCOMMERZ. Session call -> a payment page. Validation call -> VALID for the
     * transaction named in val_id ("VAL-<tran_id>") with that payment's own amount; any other val_id is unknown.
     */
    private function fakeGateway(): void
    {
        Http::fake(function (Request $request) {
            if (str_contains($request->url(), '/gwprocess/v4/api.php')) {
                return Http::response($this->sessionAnswer);
            }

            parse_str(parse_url($request->url(), PHP_URL_QUERY) ?? '', $query);
            $tranId = str_starts_with($query['val_id'] ?? '', 'VAL-') ? substr($query['val_id'], 4) : null;
            $payment = $tranId ? Payment::where('transaction_id', $tranId)->first() : null;

            if (! $payment) {
                return Http::response(['status' => 'INVALID_TRANSACTION']);
            }

            return Http::response([
                'status' => 'VALID',
                'tran_id' => $payment->transaction_id,
                'amount' => number_format($payment->amount, 2, '.', ''),
                'currency' => 'BDT',
            ]);
        });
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

    private function pendingPayment(Order $order, string $type, float $amount): Payment
    {
        return Payment::create([
            'order_id' => $order->id, 'type' => $type, 'amount' => $amount, 'status' => Payment::PENDING,
            'transaction_id' => 'WDC-'.$order->id.'-'.strtoupper(uniqid()),
        ]);
    }
}
