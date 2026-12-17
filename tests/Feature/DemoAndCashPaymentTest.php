<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Payment;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Two more ways to pay, so the whole workflow can be shown without the bKash sandbox: a labelled demo and cash by hand. */
class DemoAndCashPaymentTest extends TestCase
{
    use RefreshDatabase;

    private function order(string $status = Order::ACCEPTED): Order
    {
        $service = Service::create(['name' => 'Online Shop', 'description' => 'A shop.', 'is_active' => true]);

        return Order::create([
            'customer_id' => User::factory()->create(['role' => User::ROLE_CUSTOMER])->id,
            'service_id' => $service->id, 'requirements' => 'A shop with twenty products.', 'status' => $status,
            'price' => 20000, 'deadline' => now()->addDays(10)->toDateString(),
        ]);
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => User::ROLE_ADMIN]);
    }

    // ----- Demo payment -----

    public function test_demo_payment_pays_the_advance_and_moves_the_order_on(): void
    {
        config(['services.demo_payment' => true]);
        $order = $this->order();

        $this->actingAs($order->customer)->post('/customer/orders/'.$order->id.'/pay-advance', ['method' => 'demo'])
            ->assertRedirect();
        $payment = Payment::first();
        $this->assertEquals('demo', $payment->method);
        $this->assertEquals(6000, $payment->amount);
        $this->assertEquals('Pending', $payment->status, 'nothing is paid before the customer presses Pay on the demo page');

        $this->actingAs($order->customer)->get('/customer/payments/'.$payment->id.'/demo')->assertOk()->assertSee('DEMO PAYMENT');

        $this->actingAs($order->customer)->post('/customer/payments/'.$payment->id.'/demo/pay')
            ->assertRedirect('/customer/orders?payment=success&order='.$order->id);

        $this->assertEquals('Paid', $payment->fresh()->status);
        $this->assertEquals(Order::ADVANCE_PAID, $order->fresh()->status);
    }

    public function test_demo_payment_can_be_cancelled(): void
    {
        config(['services.demo_payment' => true]);
        $order = $this->order();

        $this->actingAs($order->customer)->post('/customer/orders/'.$order->id.'/pay-advance', ['method' => 'demo']);
        $payment = Payment::first();
        $this->actingAs($order->customer)->post('/customer/payments/'.$payment->id.'/demo/cancel')->assertRedirect();

        $this->assertEquals('Failed', $payment->fresh()->status);
        $this->assertEquals(Order::ACCEPTED, $order->fresh()->status);
    }

    public function test_demo_payment_is_refused_when_it_is_switched_off(): void
    {
        config(['services.demo_payment' => false]);
        $order = $this->order();

        $this->actingAs($order->customer)->post('/customer/orders/'.$order->id.'/pay-advance', ['method' => 'demo'])
            ->assertSessionHas('error');

        $this->assertEquals(0, Payment::count());
    }

    public function test_the_demo_button_is_shown_only_when_it_is_switched_on(): void
    {
        $order = $this->order();

        config(['services.demo_payment' => false]);
        $this->actingAs($order->customer)->get('/customer/orders/'.$order->id)->assertDontSee('Demo payment')->assertSee('Pay by hand');

        config(['services.demo_payment' => true]);
        $this->actingAs($order->customer)->get('/customer/orders/'.$order->id)->assertSee('Demo payment')->assertSee('Pay by hand');
    }

    public function test_nobody_else_can_open_or_pay_a_demo_payment(): void
    {
        config(['services.demo_payment' => true]);
        $order = $this->order();
        $this->actingAs($order->customer)->post('/customer/orders/'.$order->id.'/pay-advance', ['method' => 'demo']);
        $payment = Payment::first();

        $stranger = User::factory()->create(['role' => User::ROLE_CUSTOMER]);
        $this->actingAs($stranger)->get('/customer/payments/'.$payment->id.'/demo')->assertNotFound();
        $this->actingAs($stranger)->post('/customer/payments/'.$payment->id.'/demo/pay')->assertNotFound();
        $this->assertEquals('Pending', $payment->fresh()->status);
    }

    public function test_the_demo_payment_cannot_be_paid_twice(): void
    {
        config(['services.demo_payment' => true]);
        $order = $this->order();
        $this->actingAs($order->customer)->post('/customer/orders/'.$order->id.'/pay-advance', ['method' => 'demo']);
        $payment = Payment::first();

        $this->actingAs($order->customer)->post('/customer/payments/'.$payment->id.'/demo/pay');
        $this->actingAs($order->customer)->post('/customer/payments/'.$payment->id.'/demo/pay')->assertRedirect();

        $this->assertEquals(1, Payment::where('status', 'Paid')->count());
        $this->assertEquals(Order::ADVANCE_PAID, $order->fresh()->status);
    }

    // ----- Cash (by hand) -----

    public function test_cash_waits_for_the_admin_and_the_admin_confirms_it(): void
    {
        $order = $this->order();

        $this->actingAs($order->customer)->post('/customer/orders/'.$order->id.'/pay-advance', ['method' => 'cash'])
            ->assertSessionHas('success');
        $payment = Payment::first();
        $this->assertEquals('cash', $payment->method);
        $this->assertEquals('Pending', $payment->status);
        $this->assertEquals(Order::ACCEPTED, $order->fresh()->status, 'the order does not move before the admin confirms');

        $this->actingAs($this->admin())->get('/admin/orders/'.$order->id)->assertSee('Cash payment waiting for you')->assertSee('Confirm cash received');

        $this->actingAs($this->admin())->post('/admin/payments/'.$payment->id.'/confirm')->assertSessionHas('success');

        $this->assertEquals('Paid', $payment->fresh()->status);
        $this->assertEquals(Order::ADVANCE_PAID, $order->fresh()->status);
    }

    public function test_the_customer_cannot_confirm_their_own_cash_payment(): void
    {
        $order = $this->order();
        $this->actingAs($order->customer)->post('/customer/orders/'.$order->id.'/pay-advance', ['method' => 'cash']);
        $payment = Payment::first();

        $this->actingAs($order->customer)->post('/admin/payments/'.$payment->id.'/confirm')->assertRedirect();

        $this->assertEquals('Pending', $payment->fresh()->status);
        $this->assertEquals(Order::ACCEPTED, $order->fresh()->status);
    }

    public function test_choosing_cash_again_replaces_the_waiting_one(): void
    {
        $order = $this->order();
        $this->actingAs($order->customer)->post('/customer/orders/'.$order->id.'/pay-advance', ['method' => 'cash']);
        $this->actingAs($order->customer)->post('/customer/orders/'.$order->id.'/pay-advance', ['method' => 'cash']);

        $this->assertEquals(1, Payment::where('status', 'Pending')->count());
        $this->assertEquals(1, Payment::where('status', 'Failed')->count());
    }

    public function test_the_final_payment_can_be_made_by_cash_too(): void
    {
        $order = $this->order(Order::PREVIEW_APPROVED);

        $this->actingAs($order->customer)->post('/customer/orders/'.$order->id.'/pay-final', ['method' => 'cash']);
        $payment = Payment::first();
        $this->assertEquals(14000, $payment->amount);

        $this->actingAs($this->admin())->post('/admin/payments/'.$payment->id.'/confirm');

        $this->assertEquals(Order::FULLY_PAID, $order->fresh()->status);
    }

    public function test_a_cash_payment_is_closed_when_the_step_is_already_paid(): void
    {
        $order = $this->order();
        $this->actingAs($order->customer)->post('/customer/orders/'.$order->id.'/pay-advance', ['method' => 'cash']);
        $cash = Payment::first();

        // The customer paid another way meanwhile: the order has moved on
        $order->update(['status' => Order::ADVANCE_PAID]);

        $this->actingAs($this->admin())->post('/admin/payments/'.$cash->id.'/confirm')->assertSessionHas('error');
        $this->assertEquals('Failed', $cash->fresh()->status);
    }

    public function test_the_receipt_shows_how_it_was_paid(): void
    {
        $order = $this->order();
        $this->actingAs($order->customer)->post('/customer/orders/'.$order->id.'/pay-advance', ['method' => 'cash']);
        $payment = Payment::first();
        $this->actingAs($this->admin())->post('/admin/payments/'.$payment->id.'/confirm');

        $this->actingAs($order->customer)->get('/payments/'.$payment->id.'/receipt')->assertOk()->assertSee('Cash (by hand)');
    }
}
