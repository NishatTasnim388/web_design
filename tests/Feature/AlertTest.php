<?php

namespace Tests\Feature;

use App\Models\Alert;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The notification bell of the admin and the customer. */
class AlertTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_new_order_tells_the_admin_and_an_offer_tells_the_customer(): void
    {
        [$admin, $customer, $service] = $this->people();

        $this->actingAs($customer)->post('/customer/orders', ['service_id' => $service->id, 'requirements' => 'I need a website with five pages for my shop.']);
        $order = Order::first();
        $this->assertEquals(1, Alert::where('user_id', $admin->id)->count());

        $this->actingAs($admin)->post('/admin/orders/'.$order->id.'/approve', ['price' => 20000, 'deadline' => now()->addDays(20)->toDateString()]);
        $this->assertEquals(1, Alert::where('user_id', $customer->id)->count());

        $this->actingAs($customer)->get('/customer/orders')->assertSee('1 new notification');
        $this->actingAs($customer)->get('/notifications')->assertSee('has a price offer')->assertSee('NEW');
        // Seen once, so no number any more
        $this->actingAs($customer)->get('/notifications')->assertSee('has a price offer')->assertSee('0 new notification');
    }

    public function test_a_payment_notifies_both_only_once(): void
    {
        [$admin, $customer, $service] = $this->people();
        $order = Order::create(['customer_id' => $customer->id, 'service_id' => $service->id, 'requirements' => 'A website.', 'status' => Order::ACCEPTED, 'price' => 20000]);
        $payment = Payment::create(['order_id' => $order->id, 'type' => Payment::TYPE_ADVANCE, 'method' => Payment::METHOD_DEMO, 'amount' => 6000, 'status' => Payment::PENDING, 'transaction_id' => 'T-1']);

        $payment->markAsPaid(['demo' => true]);
        $payment->markAsPaid(['demo' => true]);

        $this->assertEquals(1, Alert::where('user_id', $admin->id)->count());
        $this->assertEquals(1, Alert::where('user_id', $customer->id)->count());
    }

    public function test_one_user_never_sees_the_notifications_of_another(): void
    {
        [$admin, $customer] = $this->people();
        Alert::send($admin->id, 'Secret admin note.', '/admin/orders');

        $this->actingAs($customer)->get('/notifications')->assertDontSee('Secret admin note.');
        $this->assertFalse(Alert::first()->is_read);
    }

    public function test_opening_the_page_of_a_notification_marks_it_read(): void
    {
        [$admin, $customer, $service] = $this->people();
        $order = Order::create(['customer_id' => $customer->id, 'service_id' => $service->id, 'requirements' => 'A website.', 'status' => Order::OFFERED, 'price' => 20000]);
        Alert::send($customer->id, 'Your order has a price offer.', route('customer.orders.show', $order).'#offer');
        Alert::send($customer->id, 'Something about another page.', route('customer.orders.index'));

        $this->actingAs($customer)->get('/customer')->assertSee('2 new notification');

        // Open the order (not the notification list): only its notification is read
        $this->actingAs($customer)->get('/customer/orders/'.$order->id)->assertSee('1 new notification');
        $this->assertEquals(['Something about another page.'], Alert::where('is_read', false)->pluck('message')->all());
    }

    private function people(): array
    {
        return [
            User::factory()->create(['role' => User::ROLE_ADMIN]),
            User::factory()->create(['role' => User::ROLE_CUSTOMER]),
            Service::create(['name' => 'Business Website', 'description' => 'A company website.', 'is_active' => true]),
        ];
    }
}
