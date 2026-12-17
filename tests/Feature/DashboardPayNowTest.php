<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The customer dashboard shows a "Pay now" box when a payment waits for the customer. */
class DashboardPayNowTest extends TestCase
{
    use RefreshDatabase;

    private function order(string $status): Order
    {
        $service = Service::create(['name' => 'Online Shop', 'description' => 'A shop.', 'is_active' => true]);

        return Order::create([
            'customer_id' => User::factory()->create(['role' => User::ROLE_CUSTOMER])->id,
            'service_id' => $service->id, 'requirements' => 'A shop with twenty products.', 'status' => $status,
            'price' => 45000, 'deadline' => now()->addDays(10)->toDateString(),
        ]);
    }

    public function test_an_accepted_order_shows_the_advance_to_pay(): void
    {
        $order = $this->order(Order::ACCEPTED);

        $this->actingAs($order->customer)->get('/customer')
            ->assertOk()
            ->assertSee('Pay the 30% advance to start your project')
            ->assertSee('13,500 BDT')
            ->assertSee('Pay now');
    }

    public function test_an_approved_preview_shows_the_final_payment_to_pay(): void
    {
        $order = $this->order(Order::PREVIEW_APPROVED);

        $this->actingAs($order->customer)->get('/customer')
            ->assertSee('Pay the remaining 70% to get your website')
            ->assertSee('31,500 BDT');
    }

    public function test_no_pay_box_when_nothing_is_due(): void
    {
        $order = $this->order(Order::ADVANCE_PAID);

        $this->actingAs($order->customer)->get('/customer')->assertOk()->assertDontSee('Pay now');
    }
}
