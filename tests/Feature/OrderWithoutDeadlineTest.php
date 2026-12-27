<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The deadline column may be empty, so an order with a price but no deadline must not break any page. */
class OrderWithoutDeadlineTest extends TestCase
{
    use RefreshDatabase;

    public function test_order_pages_open_when_the_deadline_is_missing(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER]);
        $service = Service::create(['name' => 'Business Website', 'description' => 'A company website.', 'is_active' => true]);
        $order = Order::create([
            'customer_id' => $customer->id, 'service_id' => $service->id, 'requirements' => 'A website.',
            'status' => Order::OFFERED, 'price' => 20000,
        ]);

        $this->actingAs($customer)->get('/customer/orders')->assertOk()->assertSee('Not set yet');
        $this->actingAs($customer)->get('/customer/orders/'.$order->id)->assertOk()->assertSee('Not set yet');
        $this->actingAs($admin)->get('/admin/orders/'.$order->id)->assertOk()->assertSee('Not set yet');
    }
}
