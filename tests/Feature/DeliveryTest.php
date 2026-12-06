<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Payment;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Day 35: the website is delivered only after the full payment is verified.
 */
class DeliveryTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_deliver_after_the_full_payment(): void
    {
        $order = $this->makeOrder(Order::FULLY_PAID, true);

        $this->actingAs($this->admin())->post('/admin/orders/'.$order->id.'/deliver', [
            'delivery_link' => 'https://drive.google.com/final-site',
        ])->assertSessionHas('success');

        $order->refresh();
        $this->assertEquals(Order::COMPLETED, $order->status);
        $this->assertEquals('https://drive.google.com/final-site', $order->delivery_link);
    }

    public function test_delivery_is_refused_before_the_final_payment(): void
    {
        // Preview approved, but the 70% is not paid yet
        $order = $this->makeOrder(Order::PREVIEW_APPROVED, false);

        $this->actingAs($this->admin())->post('/admin/orders/'.$order->id.'/deliver', [
            'delivery_link' => 'https://drive.google.com/final-site',
        ])->assertSessionHas('error');

        $order->refresh();
        $this->assertEquals(Order::PREVIEW_APPROVED, $order->status);
        $this->assertNull($order->delivery_link);
    }

    public function test_delivery_is_refused_when_the_order_says_fully_paid_but_no_payment_is_paid(): void
    {
        // The status alone is not enough: a Paid final payment must exist
        $order = $this->makeOrder(Order::FULLY_PAID, false);

        $this->actingAs($this->admin())->post('/admin/orders/'.$order->id.'/deliver', [
            'delivery_link' => 'https://drive.google.com/final-site',
        ])->assertSessionHas('error');

        $this->assertEquals(Order::FULLY_PAID, $order->fresh()->status);
    }

    public function test_the_delivery_link_is_required_and_must_be_a_web_address(): void
    {
        $order = $this->makeOrder(Order::FULLY_PAID, true);

        $this->actingAs($this->admin())->post('/admin/orders/'.$order->id.'/deliver', ['delivery_link' => ''])
            ->assertSessionHasErrors('delivery_link');
        $this->actingAs($this->admin())->post('/admin/orders/'.$order->id.'/deliver', ['delivery_link' => 'abc'])
            ->assertSessionHasErrors('delivery_link');

        $this->assertEquals(Order::FULLY_PAID, $order->fresh()->status);
    }

    public function test_the_delivery_form_shows_only_after_the_full_payment(): void
    {
        $paid = $this->makeOrder(Order::FULLY_PAID, true);
        $notPaid = $this->makeOrder(Order::PREVIEW_APPROVED, false);
        $admin = $this->admin();

        $this->actingAs($admin)->get('/admin/orders/'.$paid->id)->assertSee('Deliver the website');
        $this->actingAs($admin)->get('/admin/orders/'.$notPaid->id)->assertDontSee('Deliver the website');
    }

    public function test_the_customer_sees_the_delivery_link_only_after_delivery(): void
    {
        $order = $this->makeOrder(Order::FULLY_PAID, true);
        $order->delivery_link = 'https://drive.google.com/final-site';
        $order->save(); // the link is saved, but the order is not Completed yet

        $this->actingAs($order->customer)->get('/customer/orders/'.$order->id)
            ->assertDontSee('https://drive.google.com/final-site');

        $order->status = Order::COMPLETED;
        $order->save();

        $this->actingAs($order->customer)->get('/customer/orders/'.$order->id)
            ->assertSee('Your finished website')
            ->assertSee('https://drive.google.com/final-site');
    }

    public function test_only_the_admin_can_deliver(): void
    {
        $order = $this->makeOrder(Order::FULLY_PAID, true);

        $this->actingAs($order->customer)->post('/admin/orders/'.$order->id.'/deliver', [
            'delivery_link' => 'https://drive.google.com/final-site',
        ])->assertRedirect('/customer');

        $this->assertEquals(Order::FULLY_PAID, $order->fresh()->status);
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => User::ROLE_ADMIN]);
    }

    /** An order in the given status; $finalPaid adds a Paid 70% payment. */
    private function makeOrder(string $status, bool $finalPaid): Order
    {
        $service = Service::create(['name' => 'Business Website', 'description' => 'A company website.', 'is_active' => true]);
        $order = Order::create([
            'customer_id' => User::factory()->create(['role' => User::ROLE_CUSTOMER])->id,
            'service_id' => $service->id,
            'requirements' => 'A simple company website with five pages.',
            'status' => $status,
            'price' => 20000,
            'deadline' => now()->addDays(30)->toDateString(),
        ]);

        if ($finalPaid) {
            Payment::create([
                'order_id' => $order->id,
                'type' => Payment::TYPE_FINAL,
                'amount' => 14000,
                'status' => Payment::PAID,
                'transaction_id' => 'WDC-'.$order->id.'-'.uniqid(),
                'paid_at' => now(),
            ]);
        }

        return $order;
    }
}
